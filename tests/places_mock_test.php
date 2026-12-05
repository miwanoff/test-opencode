<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/PlaceProvider.php';
require_once __DIR__ . '/../lib/MockPlaceProvider.php';
require_once __DIR__ . '/../lib/PlacesList.php';

/** Blocks any accidental network access while mock places are exercised. */
final class PlacesNoNetworkStream
{
    public $context;

    public function stream_open($path, $mode, $options, &$opened_path)
    {
        throw new RuntimeException('NETWORK_ATTEMPT');
    }

    public function stream_read($count)
    {
        return '';
    }

    public function stream_write($data)
    {
        return 0;
    }

    public function stream_tell()
    {
        return 0;
    }

    public function stream_eof()
    {
        return true;
    }

    public function stream_seek($offset, $whence = SEEK_SET)
    {
        return false;
    }

    public function stream_stat()
    {
        return [];
    }

    public function stream_close()
    {
    }

    public function url_stat($path, $flags)
    {
        return false;
    }
}

/**
 * Fixture-only checks for the places providers. No .env, no secrets,
 * no external request. Live-shaped fixtures mirror the documented payload.
 */

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$mock = new MockPlaceProvider();
$payload = $mock->search(['place_id' => 'mock-place-kyiv']);
$mockRow = $payload['results'][0] ?? [];
$liveShapedRow = [
    'place_id' => 'fixture-place',
    'name' => 'Fixture place',
    'categories' => ['catering.cafe'],
    'address_line1' => 'Main street 1',
    'address_line2' => 'City',
    'lat' => 50.45,
    'lon' => 30.52,
    'datasource' => ['attribution' => 'Fixture attribution'],
];

$mockKeys = array_keys($mockRow);
$liveKeys = array_keys($liveShapedRow);
sort($mockKeys);
sort($liveKeys);
$required = ['place_id', 'name', 'categories', 'address_line1', 'address_line2', 'lat', 'lon', 'datasource'];
$check('mock places payload is a results array', is_array($payload['results'] ?? null));
$check('mock and live-shaped field sets match', $mockKeys === $liveKeys);
$check('shared places fields are present', count(array_diff($required, $mockKeys)) === 0);
$check('ordinary city has a bounded list', count($payload['results']) === 3);

$check(
    'empty fixture yields no places',
    $mock->search(['place_id' => MockPlaceProvider::EMPTY_CITY_ID])['results'] === []
);

$sparse = $mock->search(['place_id' => MockPlaceProvider::SPARSE_CITY_ID])['results'][0] ?? [];
$check('sparse fixture omits optional values', ($sparse['categories'] ?? null) === [] && ($sparse['address_line1'] ?? null) === '');

try {
    $mock->search(['place_id' => MockPlaceProvider::ERROR_CITY_ID]);
    $check('error fixture raises an error', false);
} catch (RuntimeException $e) {
    $check('error fixture raises an error', true);
    $check('error text contains no secret', strpos($e->getMessage(), 'apiKey') === false);
}

$rows = PlacesList::map($payload);
$first = $rows[0] ?? [];
$check('complete row keeps name, category and info', ($first['name'] ?? '') !== '' && ($first['category'] ?? '') === 'catering.cafe' && ($first['info'] ?? '') !== '');
$check('row keeps a stable place id', ($first['place_id'] ?? '') === 'mock-place-kyiv-cafe');
$check('row keeps coordinates for selection', is_float($first['lat'] ?? null) && is_float($first['lon'] ?? null));
$check('complete row keeps all categories', ($first['categories'] ?? null) === ['catering.cafe']);
$check('complete row keeps all address lines', ($first['address_lines'] ?? null) === ['вул. Хрещатик, 12', 'Київ']);

$sparseRows = PlacesList::map($mock->search(['place_id' => MockPlaceProvider::SPARSE_CITY_ID]));
$sparseRow = $sparseRows[0] ?? [];
$check('sparse row omits optional values', ($sparseRow['category'] ?? null) === '' && ($sparseRow['info'] ?? null) === '');
$check('sparse row keeps empty detail lists', ($sparseRow['categories'] ?? null) === [] && ($sparseRow['address_lines'] ?? null) === []);

$selectedRow = PlacesList::findSelected($rows, 'mock-place-kyiv-cafe');
$check('selected row resolves from the current list', ($selectedRow['place_id'] ?? '') === 'mock-place-kyiv-cafe');
$check('unknown id resolves to no row', PlacesList::findSelected($rows, 'missing-place') === null && PlacesList::findSelected($rows, 'stale-place') === null);
$check('empty id resolves to no row', PlacesList::findSelected($rows, null) === null && PlacesList::findSelected($rows, '') === null);


$featurePayload = ['results' => [[
    'type' => 'Feature',
    'properties' => [
        'place_id' => 'fixture-feature',
        'name' => 'Feature place',
        'categories' => ['leisure.park'],
        'datasource' => ['attribution' => 'Feature attribution'],
    ],
]]];
$featureRows = PlacesList::map($featurePayload);
$check('GeoJSON properties are mapped', ($featureRows[0]['name'] ?? '') === 'Feature place');
$check('unusable rows are skipped', PlacesList::map(['results' => [['properties' => ['name' => '']]]]) === []);
$check('data-source attribution is extracted', PlacesList::dataSourceAttribution($payload) === 'Демо-набір даних');
$check('feature attribution is extracted', PlacesList::dataSourceAttribution($featurePayload) === 'Feature attribution');

$included = get_included_files();
$configPath = realpath(__DIR__ . '/../config.php');
$envPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '.env';
$check('config.php is not loaded', $configPath === false || !in_array($configPath, $included, true));
$check('.env is not loaded', !in_array($envPath, $included, true));

$blocked = [];
foreach (['http', 'https'] as $scheme) {
    if (@stream_wrapper_unregister($scheme)) {
        stream_wrapper_register($scheme, PlacesNoNetworkStream::class);
        $blocked[] = $scheme;
    }
}

$networkAttempt = false;
try {
    foreach ([
        ['place_id' => 'mock-place-kyiv'],
        ['place_id' => MockPlaceProvider::EMPTY_CITY_ID],
        ['place_id' => MockPlaceProvider::SPARSE_CITY_ID],
        ['place_id' => MockPlaceProvider::ERROR_CITY_ID],
    ] as $city) {
        try {
            $mock->search($city);
        } catch (RuntimeException $e) {
            if (strpos($e->getMessage(), 'NETWORK_ATTEMPT') === 0) {
                $networkAttempt = true;
            }
        }
    }
    $check('reserved fixtures need no network', !$networkAttempt);
} finally {
    foreach ($blocked as $scheme) {
        @stream_wrapper_restore($scheme);
    }
}

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
