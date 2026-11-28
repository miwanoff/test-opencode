<?php

declare(strict_types=1);

require __DIR__ . '/../lib/GeoapifyClient.php';
require __DIR__ . '/../lib/CitySearch.php';

/**
 * Synthetic-fixture checks only. They do not assert Geoapify real-world behavior;
 * tasks 1.2 and 1.3 still require live-response verification.
 */

$failures = 0;

$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$fixture = [
    'results' => [
        [
            'result_type' => 'city',
            'place_id' => 'city-kyiv',
            'name' => 'Kyiv',
            'country' => 'Ukraine',
            'state' => 'Kyiv City',
            'lat' => 50.45,
            'lon' => 30.52,
            'datasource' => ['attribution' => '© OpenStreetMap contributors'],
        ],
        ['result_type' => 'district', 'place_id' => 'district-x', 'name' => 'Pecherskyi District'],
        ['result_type' => 'county', 'place_id' => 'county-x', 'name' => 'Some County'],
        ['result_type' => '', 'place_id' => 'unknown-x', 'name' => 'Mystery'],
    ],
];

$valid = CitySearch::filterValid($fixture['results']);
$check('only the documented city result_type is kept', count($valid) === 1 && $valid[0]['place_id'] === 'city-kyiv');
$check('data-source attribution is extracted', CitySearch::dataSourceAttribution($fixture) === '© OpenStreetMap contributors');
$check('name is trimmed', CitySearch::normalizeName('  Київ ') === 'Київ');
$check('empty name is detected', CitySearch::normalizeName('   ') === '');

$config = [
    'GEOAPIFY_API_KEY' => 'fixture-key-not-a-secret',
    'GEOAPIFY_GEOCODING_URL' => 'https://example.invalid/geocode',
    'GEOAPIFY_RESULT_LIMIT' => 8,
];

$calls = 0;
$urlChecks = [];
$transport = static function (string $url) use (&$calls, &$urlChecks, $fixture): string {
    $calls++;
    $urlChecks[] = [
        'text' => strpos($url, 'text=') !== false,
        'type' => strpos($url, 'type=city') !== false,
        'limit' => strpos($url, 'limit=8') !== false,
    ];

    return (string) json_encode($fixture);
};
$client = new GeoapifyClient($config, $transport);

$params = $client->requestParameters('Київ');
$check('request uses type=city', ($params['type'] ?? '') === 'city');
$check('request uses limit=8', ($params['limit'] ?? 0) === 8);
$check('request parameters contain no credential', !array_key_exists('apiKey', $params));
$check('implicit country bias is disabled', ($params['bias'] ?? '') === 'countrycode:none');

$payload = $client->search('Київ');
$check('outgoing URL carries the submitted name', $urlChecks[0]['text']);
$check('outgoing URL carries type=city', $urlChecks[0]['type']);
$check('outgoing URL carries limit=8', $urlChecks[0]['limit']);
$check('a sample response decodes to a result set', count($payload['results'] ?? []) === 4);
$client->search('Київ');
$check('one request per search, no cache', $calls === 2);

$failing = new GeoapifyClient($config, static function (string $url): string {
    throw new RuntimeException('Provider request failed.');
});
try {
    $failing->search('Kyiv');
    $check('provider failure raises an error', false);
} catch (RuntimeException $e) {
    $check('failure message contains no secret', strpos($e->getMessage(), 'fixture-key-not-a-secret') === false);
}

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
