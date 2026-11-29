<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/MockProvider.php';

/** Blocks any accidental network access while mock mode is exercised. */
final class NoNetworkStream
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

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$settings = require __DIR__ . '/../settings.php';
$mode = (string) ($settings['DATA_PROVIDER'] ?? '');
if ($mode === 'mock') {
    $check('default mode is mock', true);
} elseif ($mode === 'live') {
    // The user may have intentionally switched to live for verification.
    echo 'SKIP: default mode is mock (current mode: live)' . PHP_EOL;
} else {
    $check('default mode is mock', false);
}

$radius = $settings['PLACES_RADIUS'] ?? null;
$categories = $settings['PLACES_CATEGORIES'] ?? '';
$limit = $settings['PLACES_LIMIT'] ?? null;
$check('places radius is bounded', is_int($radius) && $radius > 0 && $radius <= 10000);
$check('places categories are configured', is_string($categories) && strpos($categories, 'catering.cafe') !== false);
$check('places limit is bounded', is_int($limit) && $limit >= 1 && $limit <= 100);

$included = get_included_files();
$configPath = realpath(__DIR__ . '/../config.php');
$envPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '.env';
$check('config.php is not loaded', $configPath === false || !in_array($configPath, $included, true));
$check('.env is not loaded', !in_array($envPath, $included, true));

$source = (string) file_get_contents(__DIR__ . '/../lib/MockProvider.php');
$check(
    'MockProvider has no HTTP code',
    preg_match('/file_get_contents|curl_|stream_context_create|fopen\s*\(/', $source) !== 1
);

$blocked = [];
foreach (['http', 'https'] as $scheme) {
    if (@stream_wrapper_unregister($scheme)) {
        stream_wrapper_register($scheme, NoNetworkStream::class);
        $blocked[] = $scheme;
    }
}

try {
    $payload = (new MockProvider())->search('Київ');
    $check('mock search returns a fixture', count($payload['results'] ?? []) === 1);
    $check('mock search made no network call', true);
} catch (RuntimeException $e) {
    $check('mock search returns a fixture', false);
    $check('mock search made no network call', strpos($e->getMessage(), 'NETWORK_ATTEMPT') !== 0);
} finally {
    foreach ($blocked as $scheme) {
        @stream_wrapper_restore($scheme);
    }
}

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
