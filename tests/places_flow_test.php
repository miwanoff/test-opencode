<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/PlacesRequest.php';
require_once __DIR__ . '/../lib/MockPlaceProvider.php';
require_once __DIR__ . '/../lib/PlacesAttribution.php';

/**
 * End-to-end mock checks through index.php. No .env, no secret, no network.
 * Each POST is rendered in-process with a fixture session bucket. The test
 * pins the mock provider so the flow stays offline in either tracked mode.
 */

if (!defined('CITY_GUIDE_DATA_PROVIDER_OVERRIDE')) {
    define('CITY_GUIDE_DATA_PROVIDER_OVERRIDE', 'mock');
}

$settings = require __DIR__ . '/../settings.php';
$defaultRadius = (int) ($settings['PLACES_RADIUS'] ?? 0);
$defaultLimit = (int) ($settings['PLACES_LIMIT'] ?? 0);

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};
$contains = static function (string $html, string $needle): bool {
    return strpos($html, $needle) !== false;
};
$detailsOf = static function (string $html): string {
    if (preg_match('/<section class="place-details".*?<\/section>/s', $html, $match) === 1) {
        return $match[0];
    }

    return '';
};

/** Blocks accidental outbound requests during every rendered step. */
final class PlacesFlowNoNetworkStream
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

$sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'city-guide-places-flow-' . (string) getmypid();
if (!is_dir($sessionDir) && !mkdir($sessionDir, 0700, true) && !is_dir($sessionDir)) {
    fwrite(STDERR, 'FIXTURE_DIR_ERROR' . PHP_EOL);
    exit(1);
}
session_save_path($sessionDir);
session_id('fixture-places-flow');
session_start();

$seedChosen = static function (string $name, string $placeId, float $lat, float $lon, ?array $places = null): void {
    $city = [
        'place_id' => $placeId,
        'name' => $name,
        'country' => 'Ukraine',
        'state' => 'Fixture region',
        'lat' => $lat,
        'lon' => $lon,
    ];
    $_SESSION['city_search'] = [
        'name' => $name,
        'candidates' => [$city],
        'raw' => [$city],
        'attribution' => 'Демо-набір даних',
        'chosen' => $city,
        'chosen_raw' => $city,
        'places' => $places ?? PlacesRequest::initial(),
    ];
};

$render = static function (array $post) use (&$failures): string {
    $_POST = $post;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    ob_start();
    try {
        include __DIR__ . '/../index.php';
    } catch (Throwable $e) {
        $failures++;
        echo 'FAIL: index.php threw ' . get_class($e) . PHP_EOL;
    }

    return (string) ob_get_clean();
};

$blocked = [];
foreach (['http', 'https'] as $scheme) {
    if (@stream_wrapper_unregister($scheme)) {
        stream_wrapper_register($scheme, PlacesFlowNoNetworkStream::class);
        $blocked[] = $scheme;
    }
}

try {
    // Selecting a city offers the action but does not request places.
    $html = $render(['action' => 'search', 'city' => 'Київ']);
    $check('single city match offers a places action', $contains($html, 'data-places-form="request"') && $contains($html, 'value="places_request"'));
    $check('city selection sends no places request', !$contains($html, 'data-place-id=') && !$contains($html, 'Музей історії міста'));
    $check('places state starts idle', ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::IDLE);
    $check(
        'idle request form shows the default radius',
        $contains($html, 'name="radius"')
        && preg_match('/<option value="' . $defaultRadius . '" selected>/', $html) === 1
    );
    $check('radius does not trigger a request by itself', ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::IDLE);
    $check(
        'idle request form shows the default limit',
        $contains($html, 'name="limit"')
        && preg_match('/<option value="' . $defaultLimit . '" selected>/', $html) === 1
    );
    $check('limit does not trigger a request by itself', ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::IDLE);

    // Request uses the stored chosen city and renders complete rows.
    $html = $render(['action' => 'places_request']);
    $check('chosen city is reused', $contains($html, 'Обране місто') && $contains($html, 'Київ'));
    $check('one row per returned place', substr_count($html, 'data-place-id="') === 3);
    $check('complete row shows name, category and info', $contains($html, 'Кав’ярня') && $contains($html, 'catering.cafe') && $contains($html, 'вул. Хрещатик, 12'));
    $check('mock places show the demo label', $contains($html, 'places-attribution') && $contains($html, '<span>Демо-дані</span>'));
    $check('mock places have no Geoapify link', !$contains($html, 'Powered by Geoapify'));
    $check('markup carries no credential', !$contains($html, 'apiKey'));
    $check('request shows no details before a selection', $detailsOf($html) === '');
    $check('first request stores the default radius', ($_SESSION['city_search']['places']['radius'] ?? 0) === $defaultRadius);
    $check('first request stores the default limit', ($_SESSION['city_search']['places']['limit'] ?? 0) === $defaultLimit);
    $check(
        'filter controls offer all and configured categories',
        substr_count($html, 'data-category-filter="filter"') === 6
        && $contains($html, '>Усі<')
        && $contains($html, '>Кафе<')
        && $contains($html, '>Музеї<')
    );

    // Category filtering works on the loaded rows only.
    $html = $render(['action' => 'places_filter', 'category' => 'catering.cafe']);
    $check('filter narrows to matching rows', substr_count($html, 'data-place-id="') === 1 && $contains($html, 'Кав’ярня «Хрещатик»'));
    $check(
        'active filter is marked and stored',
        preg_match('/<button type="submit" aria-pressed="true">Кафе<\/button>/u', $html) === 1
        && ($_SESSION['city_search']['places']['filter'] ?? '') === 'catering.cafe'
    );
    $check('filtering keeps the full result set in session', count($_SESSION['city_search']['places']['rows'] ?? []) === 3);

    $html = $render(['action' => 'places_filter', 'category' => '']);
    $check(
        'show all restores every row',
        substr_count($html, 'data-place-id="') === 3
        && ($_SESSION['city_search']['places']['filter'] ?? 'x') === ''
    );

    $html = $render(['action' => 'places_filter', 'category' => 'catering.restaurant']);
    $check(
        'no matching category shows a filter message',
        $contains($html, 'data-filter-empty')
        && $contains($html, 'У цій категорії місць немає')
        && substr_count($html, 'data-place-id="') === 0
    );
    $check('filter empty state offers a reset', $contains($html, 'Показати всі місця'));

    $html = $render(['action' => 'places_filter', 'category' => '']);
    $check('reset from the empty filter restores rows', substr_count($html, 'data-place-id="') === 3);

    $html = $render(['action' => 'places_filter', 'category' => 'unknown.category']);
    $check(
        'unknown category is ignored',
        ($_SESSION['city_search']['places']['filter'] ?? 'x') === ''
        && substr_count($html, 'data-place-id="') === 3
    );

    // Radius is explicit: a posted value is stored, a refresh repeats it and
    // an unoffered value never replaces the current one.
    $html = $render(['action' => 'places_request', 'radius' => '10000']);
    $check(
        'an offered radius is stored with the result',
        ($_SESSION['city_search']['places']['radius'] ?? 0) === 10000
        && substr_count($html, 'data-place-id="') === 3
    );
    $check('the selector shows the chosen radius', preg_match('/<option value="10000" selected>/', $html) === 1);

    $html = $render(['action' => 'places_retry']);
    $check('refresh keeps the last radius', ($_SESSION['city_search']['places']['radius'] ?? 0) === 10000);
    $check('refresh form shows the stored radius', preg_match('/<option value="10000" selected>/', $html) === 1);
    $check(
        'refresh controls appear before the list',
        strpos($html, 'data-places-form="refresh"') !== false
        && strpos($html, 'class="places-list"') !== false
        && strpos($html, 'data-places-form="refresh"') < strpos($html, 'class="places-list"')
    );

    $html = $render(['action' => 'places_retry', 'radius' => '7000']);
    $check('an unoffered radius is ignored', ($_SESSION['city_search']['places']['radius'] ?? 0) === 10000);

    // A new radius replaces the list and clears selection, details and filter.
    $radiusRows = $_SESSION['city_search']['places']['rows'] ?? [];
    $radiusPlaceId = (string) ($radiusRows[0]['place_id'] ?? '');
    $render(['action' => 'places_select', 'place_id' => $radiusPlaceId]);
    $render(['action' => 'places_filter', 'category' => 'catering.cafe']);
    $html = $render(['action' => 'places_request', 'radius' => '1000']);
    $newRadiusPlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'a new radius replaces the result set and clears selection and filter',
        ($newRadiusPlaces['radius'] ?? 0) === 1000
        && array_key_exists('selected', $newRadiusPlaces)
        && $newRadiusPlaces['selected'] === null
        && ($newRadiusPlaces['filter'] ?? 'x') === ''
        && $detailsOf($html) === ''
        && substr_count($html, 'data-place-id="') === 3
    );

    // Result count is explicit: a posted value is stored, a refresh repeats it
    // and an unoffered value never replaces the current one.
    $html = $render(['action' => 'places_request', 'limit' => '50']);
    $check(
        'an offered limit is stored with the result',
        ($_SESSION['city_search']['places']['limit'] ?? 0) === 50
        && substr_count($html, 'data-place-id="') === 3
    );
    $check('the selector shows the chosen limit', preg_match('/<option value="50" selected>/', $html) === 1);

    $html = $render(['action' => 'places_retry']);
    $check('refresh keeps the last limit', ($_SESSION['city_search']['places']['limit'] ?? 0) === 50);
    $check('refresh form shows the stored limit', preg_match('/<option value="50" selected>/', $html) === 1);

    $html = $render(['action' => 'places_retry', 'limit' => '25']);
    $check('an unoffered limit is ignored', ($_SESSION['city_search']['places']['limit'] ?? 0) === 50);

    // A new limit replaces the list and clears selection, details and filter.
    $limitRows = $_SESSION['city_search']['places']['rows'] ?? [];
    $limitPlaceId = (string) ($limitRows[0]['place_id'] ?? '');
    $render(['action' => 'places_select', 'place_id' => $limitPlaceId]);
    $render(['action' => 'places_filter', 'category' => 'catering.cafe']);
    $html = $render(['action' => 'places_request', 'limit' => '12']);
    $newLimitPlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'a new limit replaces the result set and clears selection and filter',
        ($newLimitPlaces['limit'] ?? 0) === 12
        && array_key_exists('selected', $newLimitPlaces)
        && $newLimitPlaces['selected'] === null
        && ($newLimitPlaces['filter'] ?? 'x') === ''
        && $detailsOf($html) === ''
        && substr_count($html, 'data-place-id="') === 3
    );


    // Repeated activation creates a fresh result path, not a cached list.
    $html = $render(['action' => 'places_retry']);
    $freshPlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'second activation produces a fresh list',
        substr_count($html, 'data-place-id="') === 3
        && ($freshPlaces['status'] ?? '') === PlacesRequest::READY
        && array_key_exists('selected', $freshPlaces)
        && $freshPlaces['selected'] === null
    );

    // Selecting a row marks only that row; a second selection replaces it.
    $rows = $_SESSION['city_search']['places']['rows'] ?? [];
    $firstId = (string) ($rows[0]['place_id'] ?? '');
    $secondId = (string) ($rows[1]['place_id'] ?? '');
    $html = $render(['action' => 'places_select', 'place_id' => $firstId]);
    $firstMarkup = '/<li class="place-row is-selected" data-place-id="' . preg_quote($firstId, '/') . '"/';
    $check('selected row is visibly marked', preg_match($firstMarkup, $html) === 1 && substr_count($html, 'class="place-row is-selected"') === 1);
    $check('selection is stored for the chosen city', ($_SESSION['city_search']['places']['selected'] ?? '') === $firstId);
    $firstDetails = $detailsOf($html);
    $check('selection shows one details block', substr_count($html, 'data-place-details') === 1 && $firstDetails !== '');
    $check('details show name, categories, address and coordinates', $contains($firstDetails, 'Деталі місця') && $contains($firstDetails, 'Кав’ярня «Хрещатик»') && $contains($firstDetails, 'catering.cafe') && $contains($firstDetails, 'вул. Хрещатик, 12') && $contains($firstDetails, '50.44980') && $contains($firstDetails, '30.52380'));
    $selectedRowBlock = '/<li class="place-row is-selected" data-place-id="' . preg_quote($firstId, '/') . '"[^>]*>.*?data-place-details.*?<\/li>/s';
    $check('details render inside the selected row', preg_match($selectedRowBlock, $html) === 1);

    $html = $render(['action' => 'places_select', 'place_id' => $secondId]);
    $secondMarkup = '/<li class="place-row is-selected" data-place-id="' . preg_quote($secondId, '/') . '"/';
    $check('a second selection replaces the first', preg_match($secondMarkup, $html) === 1 && substr_count($html, 'class="place-row is-selected"') === 1);
    $check('new selection is stored', ($_SESSION['city_search']['places']['selected'] ?? '') === $secondId);
    $check('selection stays on the results page', $contains($html, 'Цікаві місця') && substr_count($html, 'data-place-id="') === 3);
    $secondDetails = $detailsOf($html);
    $check('details follow the new selection', substr_count($html, 'data-place-details') === 1 && $contains($secondDetails, 'Музей історії міста') && !$contains($secondDetails, 'Кав’ярня «Хрещатик»'));

    $html = $render(['action' => 'places_filter', 'category' => 'entertainment.museum']);
    $matchingDetails = $detailsOf($html);
    $check(
        'filter including the selection keeps it',
        ($_SESSION['city_search']['places']['selected'] ?? '') === $secondId
        && substr_count($html, 'data-place-id="') === 1
        && $contains($matchingDetails, 'Музей історії міста')
    );

    $html = $render(['action' => 'places_filter', 'category' => 'catering.cafe']);
    $excludingPlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'filter excluding the selection clears selection and details',
        array_key_exists('selected', $excludingPlaces)
        && $excludingPlaces['selected'] === null
        && $detailsOf($html) === ''
        && substr_count($html, 'data-place-id="') === 1
        && $contains($html, 'Кав’ярня «Хрещатик»')
    );

    $html = $render(['action' => 'places_retry']);
    $refreshPlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'refresh clears the previous details and filter',
        $detailsOf($html) === ''
        && array_key_exists('selected', $refreshPlaces)
        && $refreshPlaces['selected'] === null
        && ($refreshPlaces['filter'] ?? 'x') === ''
        && substr_count($html, 'data-place-id="') === 3
    );

    // A new city search clears the previous list, selection and filter.
    $render(['action' => 'places_filter', 'category' => 'catering.cafe']);
    $html = $render(['action' => 'search', 'city' => 'Одеса']);
    $check('new city hides old places', !$contains($html, 'Кав’ярня') && !$contains($html, 'Музей історії міста'));
    $check('new city hides old details', $detailsOf($html) === '');
    $check(
        'city search resets places state and filter',
        ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::IDLE
        && ($_SESSION['city_search']['places']['rows'] ?? null) === []
        && ($_SESSION['city_search']['places']['filter'] ?? 'x') === ''
    );
    $check('new city resets the radius to the default', ($_SESSION['city_search']['places']['radius'] ?? 0) === $defaultRadius);
    $check('new city resets the limit to the default', ($_SESSION['city_search']['places']['limit'] ?? 0) === $defaultLimit);
    $check(
        'new city request form shows the default radius',
        preg_match('/<option value="' . $defaultRadius . '" selected>/', $html) === 1
    );
    $check(
        'new city request form shows the default limit',
        preg_match('/<option value="' . $defaultLimit . '" selected>/', $html) === 1
    );
    $check('new city can request its own places', $contains($html, 'Одеса') && $contains($html, 'value="places_request"'));

    // Selecting a different city also clears stale places.
    $_SESSION['city_search'] = [
        'name' => 'Львів',
        'candidates' => [
            ['place_id' => 'mock-place-lviv-ua', 'name' => 'Львів', 'country' => 'Ukraine', 'state' => 'Lviv Oblast', 'source_index' => 0],
            ['place_id' => 'mock-place-lviv-pl', 'name' => 'Lviv', 'country' => 'Poland', 'state' => 'Lower Silesia', 'source_index' => 1],
        ],
        'raw' => [
            ['place_id' => 'mock-place-lviv-ua', 'name' => 'Львів', 'lat' => 49.84, 'lon' => 24.03],
            ['place_id' => 'mock-place-lviv-pl', 'name' => 'Lviv', 'lat' => 51.11, 'lon' => 17.03],
        ],
        'attribution' => 'Демо-набір даних',
        'chosen' => null,
        'chosen_raw' => null,
        'places' => [
            'status' => PlacesRequest::READY,
            'rows' => [['source_index' => 0, 'place_id' => 'stale-place', 'name' => 'Старе місце', 'category' => '', 'info' => '', 'lat' => null, 'lon' => null]],
            'selected' => 'stale-place',
            'attribution' => '',
            'retry' => false,
            'city_id' => 'old-city',
            'radius' => 10000,
            'limit' => 50,
        ],
    ];
    $html = $render(['action' => 'select', 'place_id' => 'mock-place-lviv-pl']);
    $check('city selection clears stale places', !$contains($html, 'Старе місце') && !$contains($html, 'data-place-id="stale-place"'));
    $stalePlaces = $_SESSION['city_search']['places'] ?? [];
    $check(
        'stale selection is cleared',
        ($stalePlaces['status'] ?? '') === PlacesRequest::IDLE
        && array_key_exists('selected', $stalePlaces)
        && $stalePlaces['selected'] === null
    );
    $check('city selection resets the radius', ($stalePlaces['radius'] ?? 0) === $defaultRadius);
    $check('city selection resets the limit', ($stalePlaces['limit'] ?? 0) === $defaultLimit);

    // A places action must not repeat city geocoding.
    $seedChosen('Фіктивне місто', 'fixture-city', 50.45, 30.52);
    $html = $render(['action' => 'places_request']);
    $check('places action reuses stored city without geocoding', $contains($html, 'Фіктивне місто') && !$contains($html, 'Місто не знайдено') && $contains($html, 'data-place-id="'));
    $check('unknown city name did not replace the chosen row', ($_SESSION['city_search']['chosen']['name'] ?? '') === 'Фіктивне місто');

    // Empty provider fixture: no-places message with retry.
    $seedChosen('Порожнє місто', MockPlaceProvider::EMPTY_CITY_ID, 50.45, 30.52);
    $html = $render(['action' => 'places_request']);
    $check('empty fixture shows no-places message', $contains($html, 'Місць не знайдено') && ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::EMPTY);
    $check('empty fixture offers retry', $contains($html, 'value="places_retry"') && ($_SESSION['city_search']['places']['retry'] ?? false) === true);
    $check('empty fixture has no rows', substr_count($html, 'data-place-id="') === 0);

    // Error provider fixture: request-error with retry and no substituted rows.
    $seedChosen('Місто з помилкою', MockPlaceProvider::ERROR_CITY_ID, 50.45, 30.52);
    $html = $render(['action' => 'places_request']);
    $check('error fixture shows request-error state', $contains($html, 'Помилка запиту місць') && ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::ERROR);
    $check('error fixture offers retry', $contains($html, 'value="places_retry"') && ($_SESSION['city_search']['places']['retry'] ?? false) === true);
    $check('error fixture substitutes no results', substr_count($html, 'data-place-id="') === 0 && !$contains($html, 'Кав’ярня'));

    $html = $render(['action' => 'places_retry']);
    $check('retry targets the same chosen city', $contains($html, 'Місто з помилкою') && ($_SESSION['city_search']['chosen']['place_id'] ?? '') === MockPlaceProvider::ERROR_CITY_ID);
    $check('retry keeps the request-error state', ($_SESSION['city_search']['places']['status'] ?? '') === PlacesRequest::ERROR);

    // Sparse fixture: optional fields are omitted, not filled with placeholders.
    $seedChosen('Місто з одним місцем', MockPlaceProvider::SPARSE_CITY_ID, 50.45, 30.52);
    $html = $render(['action' => 'places_request']);
    $check('sparse row shows the name', $contains($html, 'Місце без додаткових даних') && substr_count($html, 'data-place-id="') === 1);
    $check('sparse row omits category and info', !$contains($html, 'place-category') && !$contains($html, 'place-info'));

    $sparseId = (string) ($_SESSION['city_search']['places']['rows'][0]['place_id'] ?? '');
    $html = $render(['action' => 'places_select', 'place_id' => $sparseId]);
    $sparseDetails = $detailsOf($html);
    $check('sparse details show the name only', $contains($sparseDetails, 'Місце без додаткових даних') && !$contains($sparseDetails, 'Категорії:') && !$contains($sparseDetails, 'Адреса:') && !$contains($sparseDetails, 'Координати:'));

    // Attribution is mode-aware without reading any secret configuration.
    $mockAttribution = PlacesAttribution::render(true, 'Демо-набір даних');
    $liveAttribution = PlacesAttribution::render(false, '© OpenStreetMap contributors');
    $check('mock attribution uses demo label only', $contains($mockAttribution, 'Демо-дані') && !$contains($mockAttribution, 'geoapify'));
    $check('live attribution has link and data-source credit', $contains($liveAttribution, 'Powered by Geoapify') && $contains($liveAttribution, 'https://www.geoapify.com/') && $contains($liveAttribution, '© OpenStreetMap contributors'));

    // Loading state is client-side only; no client-side fetching is introduced.
    $js = (string) file_get_contents(__DIR__ . '/../assets/app.js');
    $check('places forms reveal loading', $contains($js, 'data-places-form') && $contains($js, 'loading.hidden = false'));
    $check('places forms disable submit', $contains($js, 'button.disabled = true'));
    $check('no client-side fetch was introduced', preg_match('/\bfetch\s*\(/', $js) !== 1);
    $check('changing the radius alone submits nothing', preg_match('/(addEventListener\(\s*[\'"]change|onchange\s*=)/', $js) !== 1);
    $check('loading element exists', $contains($html, 'id="loading"'));
} finally {
    foreach ($blocked as $scheme) {
        @stream_wrapper_restore($scheme);
    }
    session_write_close();
    foreach (glob($sessionDir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($sessionDir);
}

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
