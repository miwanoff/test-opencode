<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/CityProvider.php';
require_once __DIR__ . '/../lib/CitySearch.php';
require_once __DIR__ . '/../lib/GeoapifyProvider.php';

/**
 * Controlled live-path checks: service error, timeout and recovery.
 *
 * Fixture key, in-memory transport, no .env, no network, no real secret.
 * Assertions describe behavior, not a fixed number of Geoapify results.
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

$name = 'Київ';
$city = [
    'result_type' => 'city',
    'place_id' => 'fixture-place-kyiv',
    'name' => 'Kyiv',
    'country' => 'Ukraine',
    'state' => 'Kyiv City',
    'lat' => 50.45,
    'lon' => 30.52,
    'rank' => ['confidence' => 1.0],
    'datasource' => ['attribution' => 'Fixture attribution'],
];
$noise = [
    'result_type' => 'district',
    'place_id' => 'fixture-district',
    'name' => 'Some district',
];
$body = (string) json_encode(['results' => [$city, $noise]]);

$behaviors = ['service_error', 'timeout', 'ok'];
$calls = 0;
$urls = [];

$transport = static function (string $url) use (&$calls, &$urls, &$behaviors, $body): string {
    $calls++;
    $urls[] = $url;
    $behavior = array_shift($behaviors) ?? 'ok';

    if ($behavior === 'service_error') {
        throw new RuntimeException('Provider returned an error.');
    }
    if ($behavior === 'timeout') {
        throw new RuntimeException('Provider request failed.');
    }

    return $body;
};

$provider = new GeoapifyProvider($config, $transport);

// 5.3 — service error propagates as an error, never as demo data.
try {
    $provider->search($name);
    $check('service error raises an error', false);
} catch (RuntimeException $e) {
    $message = $e->getMessage();
    $check('service error raises an error', $message === 'Provider returned an error.');
    $check('service error text has no fixture key', strpos($message, 'fixture-key') === false);
    $check('service error text has no URL', strpos($message, 'example.invalid') === false);
    $check('service error is not replaced by demo data', stripos($message, 'mock') === false && strpos($message, 'Демо') === false);
}

// 5.3 — timeout is a separate controlled failure with the same neutral mapping.
try {
    $provider->search($name);
    $check('timeout raises an error', false);
} catch (RuntimeException $e) {
    $message = $e->getMessage();
    $check('timeout raises an error', $message === 'Provider request failed.');
    $check('timeout text has no fixture key', strpos($message, 'fixture-key') === false);
    $check('timeout text has no URL', strpos($message, 'example.invalid') === false);
    $check('timeout is not replaced by demo data', stripos($message, 'mock') === false && strpos($message, 'Демо') === false);
}

// 5.3 — retry after failures issues a new request and recovers, no cache/fallback.
try {
    $payload = $provider->search($name);
    $results = isset($payload['results']) && is_array($payload['results']) ? $payload['results'] : [];
    $valid = CitySearch::filterValid($results);
    $check('retry recovers with a provider payload', $results !== []);
    $check('recovered payload contains a valid city', count($valid) >= 1);
    $check('invalid types remain hidden after recovery', count($valid) < count($results));
    $check('attribution is available after recovery', CitySearch::dataSourceAttribution($payload) !== '');
    $check('each attempt made its own request', $calls === 3);

    $lastUrl = $urls[2] ?? '';
    $check('retry keeps the submitted name', strpos($lastUrl, rawurlencode($name)) !== false);
    $check('retry keeps city-scoped parameters', strpos($lastUrl, 'type=city') !== false && strpos($lastUrl, 'limit=8') !== false);
} catch (RuntimeException $e) {
    $check('retry recovers with a provider payload', false);
}

// 5.3 — index.php maps provider failures to the neutral, retryable UI state.
$index = (string) file_get_contents(__DIR__ . '/../index.php');
$script = (string) file_get_contents(__DIR__ . '/../assets/app.js');
$check('provider failure maps to request-error state', strpos($index, 'catch (RuntimeException $e)') !== false && strpos($index, "\$state = 'error';") !== false);
$check('request-error state offers retry with the original name', strpos($index, 'Помилка запиту') !== false && strpos($index, 'Повторити пошук') !== false && strpos($index, 'name="city" value="<?= $e($name) ?>"') !== false);
$check('raw provider error text is never echoed', strpos($index, 'echo $e->getMessage()') === false && strpos($index, 'echo $throwable->getMessage()') === false);
$check('loading indication is shown on submit', strpos($script, 'loading.hidden = false') !== false);

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
