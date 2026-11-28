<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/CityProvider.php';
require_once __DIR__ . '/../lib/CitySearch.php';
require_once __DIR__ . '/../lib/MockProvider.php';
require_once __DIR__ . '/../lib/GeoapifyProvider.php';

/**
 * Shared-contract and scenario checks. Fixtures only: no .env, no secrets,
 * no external request. GeoapifyProvider uses an in-memory transport.
 */

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$config = [
    'GEOAPIFY_API_KEY' => 'fixture-key-not-a-secret',
    'GEOAPIFY_GEOCODING_URL' => 'https://example.invalid/geocode',
    'GEOAPIFY_RESULT_LIMIT' => 8,
];

$rawResult = [
    'result_type' => 'city',
    'place_id' => 'fixture-place-kyiv',
    'name' => 'Київ',
    'country' => 'Ukraine',
    'state' => 'Kyiv City',
    'county' => '',
    'lat' => 50.45,
    'lon' => 30.52,
    'rank' => ['confidence' => 1.0],
    'datasource' => ['attribution' => 'Fixture attribution'],
];
$rawJson = (string) json_encode(['results' => [$rawResult]]);
$calls = 0;
$transport = static function (string $url) use (&$calls, $rawJson): string {
    $calls++;

    return $rawJson;
};

$mock = new MockProvider();
$live = new GeoapifyProvider($config, $transport);
$mockPayload = $mock->search('Київ');
$livePayload = $live->search('Київ');

// 3.5 — one shared internal format.
$mockKeys = array_keys($mockPayload['results'][0] ?? []);
$liveKeys = array_keys($livePayload['results'][0] ?? []);
sort($mockKeys);
sort($liveKeys);
$required = ['result_type', 'place_id', 'name', 'country', 'state', 'county', 'lat', 'lon', 'rank', 'datasource'];
$check('both providers return a results array', is_array($mockPayload['results'] ?? null) && is_array($livePayload['results'] ?? null));
$check('providers expose identical field sets', $mockKeys === $liveKeys);
$check('shared contract fields are present', count(array_diff($required, $mockKeys)) === 0);
$check('live adapter calls the client once', $calls === 1);

// 3.2 — mixed types are filtered for every provider.
$mixed = $mock->search(MockProvider::MULTIPLE_QUERY)['results'];
$mixedTypes = array_column($mixed, 'result_type');
$valid = CitySearch::filterValid($mixed);
$check('mixed fixture includes invalid types', in_array('district', $mixedTypes, true) && in_array('county', $mixedTypes, true) && in_array('', $mixedTypes, true));
$check('filter keeps only cities', count($valid) === 3);
$check('filtered list carries country or region', ($valid[0]['country'] ?? '') !== '' || ($valid[0]['region'] ?? '') !== '');

// 4.2 and 3.6 — single, empty and error fixtures.
$one = CitySearch::filterValid($mock->search(MockProvider::ONE_QUERY)['results']);
$check('single fixture yields one candidate', count($one) === 1);
$check('single candidate needs no disambiguation list', count($one) < 2);
$check('empty fixture yields no results', $mock->search(MockProvider::EMPTY_QUERY)['results'] === []);

try {
    $mock->search(MockProvider::ERROR_QUERY);
    $check('error fixture raises an error', false);
} catch (RuntimeException $e) {
    $check('error fixture raises an error', true);
    $check('error text contains no secret', strpos($e->getMessage(), 'fixture-key') === false);
}

// 1.3 — equivalent spellings in mock fixtures.
$placeIds = [];
foreach (['Київ', 'Kyiv', 'Kiev'] as $spelling) {
    $found = CitySearch::filterValid($mock->search($spelling)['results']);
    $placeIds[] = $found[0]['place_id'] ?? '';
}
$check('mock spellings share one place_id', count(array_unique($placeIds)) === 1 && $placeIds[0] !== '');

// Attribution is part of the shared contract.
$check('data-source attribution is available', CitySearch::dataSourceAttribution($mockPayload) !== '');

// 4.9 — a live failure is never replaced by demo data.
$failing = new GeoapifyProvider($config, static function (string $url): string {
    throw new RuntimeException('Provider request failed.');
});
try {
    $failing->search('Київ');
    $check('live failure propagates', false);
} catch (RuntimeException $e) {
    $check('live failure propagates', true);
    $check('no mock fallback on live failure', strpos($e->getMessage(), 'mock') === false);
}

// 5.1 — UI wiring for demo label, attribution and loading states.
$index = (string) file_get_contents(__DIR__ . '/../index.php');
$script = (string) file_get_contents(__DIR__ . '/../assets/app.js');
$check('demo badge is rendered', strpos($index, 'data-demo-badge') !== false && strpos($index, 'Демо-дані') !== false);
$check('attribution is mode-dependent', strpos($index, 'Powered by Geoapify') !== false && strpos($index, '$isMock') !== false);
$check('loading indicator is wired', strpos($index, 'id="loading"') !== false && strpos($script, 'data-city-search') !== false);
$check('retry and not-found states remain', strpos($index, 'Місто не знайдено') !== false && strpos($index, 'Повторити пошук') !== false);

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
