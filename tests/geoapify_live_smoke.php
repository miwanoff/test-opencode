<?php

declare(strict_types=1);

// Keep PHP's own diagnostics out of stdout/stderr and the error log. All output
// below is curated explicitly, so suppressed I/O warnings must never surface.
ini_set('display_errors', '0');
ini_set('log_errors', '0');

/**
 * Opt-in live smoke check for the Geoapify Geocoding and Places APIs.
 *
 * Run from CLI with --live or GEOAPIFY_LIVE_TESTS=1. It loads the key through
 * the existing config.php/ConfigLoader path, makes one request per API and
 * prints only status lines and result counts: no key, URL, headers, city name,
 * provider payload or configuration values. Exit code 0 means pass, 1 means
 * failure; without the opt-in flag the script skips and exits 0.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only' . PHP_EOL);
}

$cliArguments = $_SERVER['argv'] ?? [];
$enabled = in_array('--live', $cliArguments, true)
    || getenv('GEOAPIFY_LIVE_TESTS') === '1';

if (!$enabled) {
    echo 'LIVE_SMOKE: skipped (pass --live or set GEOAPIFY_LIVE_TESTS=1)' . PHP_EOL;
    exit(0);
}

// Never let PHP print a default stack trace: its arguments may contain the
// signed request URL or a provider payload.
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'LIVE_SMOKE: unexpected error (' . get_class($e) . ')' . PHP_EOL);
    exit(1);
});

require_once __DIR__ . '/../lib/ConfigException.php';
require_once __DIR__ . '/../lib/ConfigLoader.php';
require_once __DIR__ . '/../lib/CitySearch.php';
require_once __DIR__ . '/../lib/GeoapifyClient.php';
require_once __DIR__ . '/../lib/GeoapifyPlacesClient.php';

$fail = static function (string $stage, string $reason = ''): void {
    $suffix = $reason === '' ? '' : ' (' . $reason . ')';
    fwrite(STDERR, 'LIVE_SMOKE: FAIL at ' . $stage . $suffix . PHP_EOL);
    exit(1);
};

try {
    $config = require __DIR__ . '/../config.php';
    $defaults = require __DIR__ . '/../settings.php';
} catch (Throwable $e) {
    $fail('config', get_class($e));
}

echo 'LIVE_SMOKE: enabled' . PHP_EOL;
echo 'CONFIG: ok' . PHP_EOL;

try {
    $geocoder = new GeoapifyClient($config);
    $cityPayload = $geocoder->search('Київ');
} catch (Throwable $e) {
    $fail('geocoding', get_class($e));
}

$cities = CitySearch::filterValid(
    isset($cityPayload['results']) && is_array($cityPayload['results'])
        ? $cityPayload['results']
        : []
);

$city = null;
foreach ($cities as $candidate) {
    if (is_numeric($candidate['lat'] ?? null) && is_numeric($candidate['lon'] ?? null)) {
        $city = $candidate;
        break;
    }
}
if ($city === null) {
    $fail('geocoding', 'no_city_with_coordinates');
}

echo 'GEOCODING: ok (valid_results=' . count($cities) . ')' . PHP_EOL;

try {
    $places = new GeoapifyPlacesClient($config, $defaults);
    $placesPayload = $places->search($city);
} catch (Throwable $e) {
    $fail('places', get_class($e));
}

$placesCount = isset($placesPayload['results']) && is_array($placesPayload['results'])
    ? count($placesPayload['results'])
    : 0;

echo 'PLACES: ok (results=' . $placesCount . ')' . PHP_EOL;
echo 'LIVE_SMOKE: PASS' . PHP_EOL;
exit(0);
