<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/PlaceProvider.php';
require_once __DIR__ . '/../lib/MockPlaceProvider.php';
require_once __DIR__ . '/../lib/PlacesList.php';
require_once __DIR__ . '/../lib/RadiusOptions.php';
require_once __DIR__ . '/../lib/LimitOptions.php';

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

$filterOptions = PlacesList::filterOptions('tourism.sights,catering.cafe, catering.cafe, custom.thing');
$check('filter options follow configured order', array_column($filterOptions, 'value') === ['tourism.sights', 'catering.cafe', 'custom.thing']);
$check('known categories get Ukrainian labels', ($filterOptions[0]['label'] ?? '') === 'Пам’ятки' && ($filterOptions[1]['label'] ?? '') === 'Кафе');
$check('unknown category falls back to raw label', ($filterOptions[2]['label'] ?? '') === 'custom.thing');
$check('category matching is exact', PlacesList::matchesCategory(['categories' => ['catering.cafe']], 'catering.cafe'));
$check('category matching includes subcategories', PlacesList::matchesCategory(['categories' => ['catering.cafe.coffee_shop']], 'catering.cafe'));
$check('category matching ignores case', PlacesList::matchesCategory(['categories' => ['Catering.Cafe']], 'catering.cafe'));
$check('category matching rejects other categories', !PlacesList::matchesCategory(['categories' => ['leisure.park']], 'catering.cafe'));
$check('empty filter matches every row', PlacesList::matchesCategory(['categories' => []], ''));
$check('filterRows keeps all rows without a filter', PlacesList::filterRows($rows, '') === $rows);
$filteredRows = PlacesList::filterRows($rows, 'catering.cafe');
$check('filterRows narrows to matching rows', count($filteredRows) === 1 && ($filteredRows[0]['place_id'] ?? '') === 'mock-place-kyiv-cafe');

$radiusOptions = RadiusOptions::options([1000, 3000, 5000, 10000]);
$check('radius options follow the configured order', array_column($radiusOptions, 'value') === [1000, 3000, 5000, 10000]);
$check('radius options get kilometre labels', array_column($radiusOptions, 'label') === ['1 км', '3 км', '5 км', '10 км']);
$check('radius options drop invalid and duplicate values', RadiusOptions::values([1000, 1000, 0, -5, '3000', 'x']) === [1000, 3000]);
$radiusValues = RadiusOptions::values([1000, 3000, 5000, 10000]);
$check('an offered radius is accepted', RadiusOptions::resolve('5000', $radiusValues, 3000) === 5000);
$check(
    'unoffered or missing radius falls back',
    RadiusOptions::resolve('7000', $radiusValues, 3000) === 3000
    && RadiusOptions::resolve('abc', $radiusValues, 3000) === 3000
    && RadiusOptions::resolve(null, $radiusValues, 3000) === 3000
);
$check('fallback missing from options uses the first option', RadiusOptions::resolve(null, $radiusValues, 2000) === 1000);
$check('mock provider accepts and ignores a radius', count($mock->search(['place_id' => 'mock-place-kyiv'], 10000)['results']) === 3);

$limitOptions = LimitOptions::options([12, 30, 50]);
$check('limit options follow the configured order', array_column($limitOptions, 'value') === [12, 30, 50]);
$check('limit options get Ukrainian labels', array_column($limitOptions, 'label') === ['12 місць', '30 місць', '50 місць']);
$check('limit options drop invalid and duplicate values', LimitOptions::values([12, 12, 0, -5, '30', 'x']) === [12, 30]);
$limitValues = LimitOptions::values([12, 30, 50]);
$check('an offered limit is accepted', LimitOptions::resolve('50', $limitValues, 30) === 50);
$check(
    'unoffered or missing limit falls back',
    LimitOptions::resolve('25', $limitValues, 30) === 30
    && LimitOptions::resolve('abc', $limitValues, 30) === 30
    && LimitOptions::resolve(null, $limitValues, 30) === 30
);
$check('limit fallback missing from options uses the first option', LimitOptions::resolve(null, $limitValues, 20) === 12);
$check('mock provider accepts and ignores a limit', count($mock->search(['place_id' => 'mock-place-kyiv'], null, 50)['results']) === 3);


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
