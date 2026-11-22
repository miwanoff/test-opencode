<?php

declare(strict_types=1);

/**
 * Loads City Guide settings from .env located next to this file.
 *
 * Usage: $config = require __DIR__ . '/config.php';
 *
 * Returns an array with GEOAPIFY_API_KEY, GEOAPIFY_GEOCODING_URL
 * and GEOAPIFY_RESULT_LIMIT. Never print, dump or log the returned array:
 * it contains the API secret.
 */

return (static function (): array {
    $envPath = __DIR__ . DIRECTORY_SEPARATOR . '.env';

    if (!is_file($envPath) || !is_readable($envPath)) {
        throw new RuntimeException('Configuration file .env is missing or not readable.');
    }

    // Suppress native parser warnings so file contents cannot leak into output or logs.
    $values = @parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if ($values === false) {
        throw new RuntimeException('Configuration file .env cannot be parsed.');
    }

    // Validate inline: passing the secret to a helper would expose it in an exception trace.
    if (!array_key_exists('GEOAPIFY_API_KEY', $values) || trim((string) $values['GEOAPIFY_API_KEY']) === '') {
        throw new RuntimeException('Required setting is missing: GEOAPIFY_API_KEY.');
    }
    $apiKey = trim((string) $values['GEOAPIFY_API_KEY']);

    if (!array_key_exists('GEOAPIFY_GEOCODING_URL', $values) || trim((string) $values['GEOAPIFY_GEOCODING_URL']) === '') {
        throw new RuntimeException('Required setting is missing: GEOAPIFY_GEOCODING_URL.');
    }
    $geocodingUrl = trim((string) $values['GEOAPIFY_GEOCODING_URL']);
    if (filter_var($geocodingUrl, FILTER_VALIDATE_URL) === false || strpos($geocodingUrl, 'https://') !== 0) {
        throw new RuntimeException('Invalid setting: GEOAPIFY_GEOCODING_URL.');
    }

    $resultLimit = 8;
    if (array_key_exists('GEOAPIFY_RESULT_LIMIT', $values) && trim((string) $values['GEOAPIFY_RESULT_LIMIT']) !== '') {
        $parsedLimit = filter_var(
            trim((string) $values['GEOAPIFY_RESULT_LIMIT']),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 100]]
        );
        if ($parsedLimit === false) {
            throw new RuntimeException('Invalid setting: GEOAPIFY_RESULT_LIMIT.');
        }
        $resultLimit = $parsedLimit;
    }

    return [
        'GEOAPIFY_API_KEY' => $apiKey,
        'GEOAPIFY_GEOCODING_URL' => $geocodingUrl,
        'GEOAPIFY_RESULT_LIMIT' => $resultLimit,
    ];
})();
