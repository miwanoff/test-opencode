<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/PlaceProvider.php';
require_once __DIR__ . '/../lib/GeoapifyPlacesProvider.php';
require_once __DIR__ . '/../lib/PlacesList.php';
require_once __DIR__ . '/../lib/PlacesRequest.php';

/**
 * Fixture-only checks for the live adapter. The in-memory transport never
 * touches the network. No .env, no real credential, no payload is printed.
 */

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$defaults = require __DIR__ . '/../settings.php';
$config = [
    'GEOAPIFY_API_KEY' => 'fixture-key-not-a-secret',
    'GEOAPIFY_PLACES_URL' => 'https://example.invalid/places',
];
$city = ['place_id' => 'fixture-city', 'lat' => 50.45, 'lon' => 30.52];
$featureBody = (string) json_encode([
    'type' => 'FeatureCollection',
    'features' => [[
        'type' => 'Feature',
        'properties' => [
            'place_id' => 'fixture-place',
            'name' => 'Fixture cafe',
            'categories' => ['catering.cafe'],
            'address_line1' => 'Main street 1',
            'lat' => 50.4501,
            'lon' => 30.5238,
            'datasource' => ['attribution' => 'Fixture attribution'],
        ],
    ]],
]);

$calls = 0;
$capturedUrl = '';
$transport = static function (string $url) use (&$calls, &$capturedUrl, $featureBody): string {
    $calls++;
    $capturedUrl = $url;

    return $featureBody;
};

$client = new GeoapifyPlacesClient($config, $defaults, $transport);
$params = $client->requestParameters($city);
$check('public parameters carry no credential', !array_key_exists('apiKey', $params) && strpos(serialize($params), 'fixture-key') === false);
$check('initial categories are requested', strpos((string) ($params['categories'] ?? ''), 'catering.cafe') !== false);
$check('filter is a bounded circle', preg_match('/^circle:30\.52,50\.45,' . (int) $defaults['PLACES_RADIUS'] . '$/', (string) ($params['filter'] ?? '')) === 1);
$check('result limit is bounded', ($params['limit'] ?? 0) === $defaults['PLACES_LIMIT']);

$provider = new GeoapifyPlacesProvider($config, $defaults, $transport);
$payload = $provider->search($city);
$check('one request per activation', $calls === 1);
$check('outgoing URL carries the credential', strpos($capturedUrl, 'apiKey=') !== false);
$check('GeoJSON features are normalized', count($payload['results'] ?? []) === 1);

$rows = PlacesList::map($payload);
$check('live-shaped row maps to display fields', ($rows[0]['name'] ?? '') === 'Fixture cafe' && ($rows[0]['category'] ?? '') === 'catering.cafe');
$check('live attribution is available', PlacesList::dataSourceAttribution($payload) === 'Fixture attribution');

try {
    $provider->search(['place_id' => 'fixture-city-no-coordinates']);
    $check('missing coordinates are rejected', false);
} catch (RuntimeException $e) {
    $check('missing coordinates are rejected', strpos($e->getMessage(), 'coordinates') !== false);
}
$check('rejected query sends no request', $calls === 1);

// Forced live failure: the error state is reached with retry and no fallback.
$failedCalls = 0;
$failingTransport = static function (string $url) use (&$failedCalls): string {
    $failedCalls++;
    throw new RuntimeException('Provider unavailable.');
};
$failingProvider = new GeoapifyPlacesProvider($config, $defaults, $failingTransport);
$errorState = PlacesRequest::perform($failingProvider, $city);
$check('live failure reaches the error state', ($errorState['status'] ?? '') === PlacesRequest::ERROR);
$check('error state offers retry', ($errorState['retry'] ?? false) === true);
$check(
    'error state has no rows or selection',
    ($errorState['rows'] ?? null) === [] && array_key_exists('selected', $errorState) && $errorState['selected'] === null
);
$check('error state keeps the chosen city', ($errorState['city_id'] ?? '') === $city['place_id']);
$check('failed live request is attempted once', $failedCalls === 1);
$check(
    'no fixture data replaces a live failure',
    strpos(serialize($errorState), 'Кав') === false && strpos(serialize($errorState), 'fixture-key') === false
);

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
