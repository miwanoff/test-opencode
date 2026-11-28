<?php

declare(strict_types=1);

/**
 * Manual, value-free diagnosis of the local .env syntax.
 *
 * Prints only status, line numbers and fixed issue categories. It never prints
 * file contents, key names with values, the API key, the endpoint or any path.
 */

ini_set('display_errors', '0');

if (PHP_SAPI !== 'cli') {
    exit('CLI only' . PHP_EOL);
}

set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'DIAGNOSTIC_ERROR: ' . get_class($e) . PHP_EOL);
    exit(1);
});

require_once __DIR__ . '/../lib/ConfigException.php';
require_once __DIR__ . '/../lib/ConfigLoader.php';

// Extra guard: even if a future message accidentally contained a value, only
// uppercase tokens, digits, underscores and colons could reach the console.
$tokenize = static function (string $value): string {
    return preg_replace('/[^A-Z0-9_:]/', '', $value) ?? '';
};

$path = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '.env';

try {
    ConfigLoader::load($path);
    echo 'CONFIG_STATUS: ok' . PHP_EOL;
    echo 'REQUIRED_KEYS_PRESENT: yes' . PHP_EOL;
    echo 'NOTE: values are intentionally not printed.' . PHP_EOL;
    exit(0);
} catch (ConfigException $e) {
    echo 'CONFIG_STATUS: error' . PHP_EOL;
    echo 'PROBLEM: ' . $tokenize($e->getMessage()) . PHP_EOL;
}

$issues = ConfigLoader::diagnose($path);
if ($issues === []) {
    echo 'SUSPECT_LINES: none detected (check for a multi-line quoted value)' . PHP_EOL;
} else {
    foreach ($issues as $issue) {
        echo 'SUSPECT_LINE: ' . (int) $issue['line'] . ' | ' . $tokenize((string) $issue['issue']) . PHP_EOL;
    }
}

echo 'NOTE: line numbers and categories only; no values are printed.' . PHP_EOL;
