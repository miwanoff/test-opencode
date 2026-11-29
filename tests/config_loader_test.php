<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/ConfigException.php';
require_once __DIR__ . '/../lib/ConfigLoader.php';

/**
 * Fixture-only checks. The real .env is never read, written or inspected.
 * The marker below stands in for a secret and must never appear in output.
 */

$failures = 0;
$check = static function (string $label, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$condition) {
        $failures++;
    }
};

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'city-guide-config-' . (string) getmypid();
if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
    fwrite(STDERR, 'FIXTURE_DIR_ERROR' . PHP_EOL);
    exit(1);
}

$marker = 'fixture-value-DO-NOT-PRINT-42';
$files = [
    'valid' => $dir . DIRECTORY_SEPARATOR . 'valid.ini',
    'parse' => $dir . DIRECTORY_SEPARATOR . 'parse.ini',
    'missing' => $dir . DIRECTORY_SEPARATOR . 'missing.ini',
    'url' => $dir . DIRECTORY_SEPARATOR . 'url.ini',
    'places_default' => $dir . DIRECTORY_SEPARATOR . 'places_default.ini',
    'places_custom' => $dir . DIRECTORY_SEPARATOR . 'places_custom.ini',
    'places_url' => $dir . DIRECTORY_SEPARATOR . 'places_url.ini',
    'hash_comment' => $dir . DIRECTORY_SEPARATOR . 'hash_comment.ini',
];

file_put_contents(
    $files['valid'],
    "GEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\nGEOAPIFY_RESULT_LIMIT=8\n"
);
file_put_contents(
    $files['parse'],
    "[broken\nGEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\n"
);
file_put_contents($files['missing'], "GEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\n");
file_put_contents(
    $files['url'],
    "GEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=http://example.invalid/geocode\n"
);
file_put_contents(
    $files['places_default'],
    "GEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\n"
);
file_put_contents(
    $files['places_custom'],
    "GEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\nGEOAPIFY_PLACES_URL=https://example.invalid/places\n"
);
file_put_contents(
    $files['places_url'],
    "GEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\nGEOAPIFY_PLACES_URL=http://example.invalid/places\n"
);
file_put_contents(
    $files['hash_comment'],
    "# comment with parentheses (broken)\nGEOAPIFY_API_KEY={$marker}\nGEOAPIFY_GEOCODING_URL=https://example.invalid/geocode\n"
);

$messageOf = static function (string $path): string {
    try {
        ConfigLoader::load($path);

        return '';
    } catch (ConfigException $e) {
        return $e->getMessage();
    }
};

try {
    $config = ConfigLoader::load($files['valid']);
    $check('valid fixture loads', ($config['GEOAPIFY_API_KEY'] ?? '') === $marker);
    $check('valid fixture keeps limit', ($config['GEOAPIFY_RESULT_LIMIT'] ?? 0) === 8);
} catch (Throwable $e) {
    $check('valid fixture loads', false);
}

try {
    $defaultPlaces = ConfigLoader::load($files['places_default']);
    $check('places URL has an official default', ($defaultPlaces['GEOAPIFY_PLACES_URL'] ?? '') === ConfigLoader::DEFAULT_PLACES_URL);
} catch (Throwable $e) {
    $check('places URL has an official default', false);
}

ob_start();
try {
    $customPlaces = ConfigLoader::load($files['places_custom']);
    $printed = (string) ob_get_clean();
    $check('custom places URL is accepted', ($customPlaces['GEOAPIFY_PLACES_URL'] ?? '') === 'https://example.invalid/places');
    $check('loader prints no secret', strpos($printed, $marker) === false);
} catch (Throwable $e) {
    ob_end_clean();
    $check('custom places URL is accepted', false);
    $check('loader prints no secret', false);
}
$check('invalid places URL is reported by key name only', $messageOf($files['places_url']) === 'INVALID_KEY:GEOAPIFY_PLACES_URL');

$parseMessage = $messageOf($files['parse']);
$check('parse failure detected', strpos($parseMessage, 'PARSE_ERROR') === 0);
$check('parse failure reports a line number', strpos($parseMessage, 'LINE_1') !== false);
$check('parse failure hides the value', strpos($parseMessage, $marker) === false);
$check('parse failure hides raw syntax', strpos($parseMessage, '{broken') === false);

$issues = ConfigLoader::diagnose($files['parse']);
$check('diagnosis finds a suspect line', count($issues) >= 1 && ($issues[0]['line'] ?? 0) === 1);
$check('diagnosis exposes only a category', strpos(serialize($issues), $marker) === false);
$check('diagnosis category is an allowlisted token', preg_match('/^[A-Z_]+$/', (string) ($issues[0]['issue'] ?? '')) === 1);

$hashMessage = $messageOf($files['hash_comment']);
$hashIssues = ConfigLoader::diagnose($files['hash_comment']);
$check('hash comment with parentheses is rejected', strpos($hashMessage, 'PARSE_ERROR:LINE_1:') === 0);
$check('hash comment failure reports a line', count($hashIssues) >= 1 && ($hashIssues[0]['line'] ?? 0) === 1);
$check('hash comment diagnosis hides the value', strpos(serialize($hashIssues), $marker) === false);

$check('missing key has a value-free message', $messageOf($files['missing']) === 'MISSING_KEY:GEOAPIFY_API_KEY');
$check('invalid URL is reported by key name only', $messageOf($files['url']) === 'INVALID_KEY:GEOAPIFY_GEOCODING_URL');
$check('missing file is reported generically', $messageOf($dir . DIRECTORY_SEPARATOR . 'absent.ini') === 'CONFIG_FILE_MISSING');

foreach ($files as $path) {
    @unlink($path);
}
@rmdir($dir);

echo $failures === 0 ? 'ALL CHECKS PASSED' . PHP_EOL : $failures . ' CHECK(S) FAILED' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
