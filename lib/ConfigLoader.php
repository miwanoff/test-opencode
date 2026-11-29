<?php

declare(strict_types=1);

require_once __DIR__ . '/ConfigException.php';

/**
 * Parses the local configuration file without ever echoing its contents.
 *
 * All exception messages contain only key names, line numbers and issue
 * categories. No value, no absolute path and no parser output is included.
 */
final class ConfigLoader
{
    public const DEFAULT_PLACES_URL = 'https://api.geoapify.com/v2/places';

    public static function load(string $path): array
    {
        if (!is_file($path)) {
            throw new ConfigException('CONFIG_FILE_MISSING');
        }
        if (!is_readable($path)) {
            throw new ConfigException('CONFIG_FILE_UNREADABLE');
        }

        $values = @parse_ini_file($path, false, INI_SCANNER_RAW);
        if ($values === false) {
            $issues = self::diagnose($path);
            $first = $issues[0] ?? null;
            $detail = $first === null
                ? 'PARSE_ERROR'
                : 'PARSE_ERROR:LINE_' . $first['line'] . ':' . $first['issue'];

            throw new ConfigException($detail);
        }

        return self::validate($values);
    }

    /**
     * Line-level diagnosis for a malformed file.
     *
     * Each line is parsed in isolation with parse_ini_string(), so no value is
     * written to disk and no file content is returned. Issue categories are
     * fixed strings; values are never included in the result.
     *
     * @return array<int, array{line:int, issue:string}>
     */
    public static function diagnose(string $path): array
    {
        $lines = @file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return [];
        }

        $issues = [];
        foreach ($lines as $index => $line) {
            $trimmed = trim($line);
            // Only `;` is a reliable INI comment marker here: `#` comments
            // containing parentheses break parse_ini_file(), so they must be
            // diagnosed instead of silently skipped.
            if ($trimmed === '' || $trimmed[0] === ';') {
                continue;
            }
            if (@parse_ini_string($trimmed, false, INI_SCANNER_RAW) !== false) {
                continue;
            }

            $issues[] = ['line' => $index + 1, 'issue' => self::classify($trimmed)];
        }

        return $issues;
    }

    /**
     * Names a problem category without returning or inspecting the value.
     */
    private static function classify(string $line): string
    {
        if (strpos($line, '=') === false) {
            return $line[0] === '[' ? 'SECTION_SYNTAX' : 'MISSING_EQUALS';
        }

        $parts = explode('=', $line, 2);
        if (preg_match('/^[A-Za-z0-9_.-]+$/', trim($parts[0])) !== 1) {
            return 'INVALID_KEY';
        }

        $value = trim($parts[1] ?? '');
        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];

            return strlen($value) < 2 || substr($value, -1) !== $quote
                ? 'UNCLOSED_QUOTE'
                : 'QUOTED_VALUE_SYNTAX';
        }

        $reserved = '{}|&~!();,"' . "'" . '\\#=';
        if (strpbrk($value, $reserved) !== false) {
            return 'UNQUOTED_RESERVED_CHAR';
        }

        return 'UNQUOTED_VALUE_SYNTAX';
    }

    /**
     * @param array $values Raw INI values; never logged or returned to output.
     * @return array Associative configuration used by the application.
     */
    private static function validate(array $values): array
    {
        if (!array_key_exists('GEOAPIFY_API_KEY', $values) || trim((string) $values['GEOAPIFY_API_KEY']) === '') {
            throw new ConfigException('MISSING_KEY:GEOAPIFY_API_KEY');
        }
        $apiKey = trim((string) $values['GEOAPIFY_API_KEY']);

        if (!array_key_exists('GEOAPIFY_GEOCODING_URL', $values) || trim((string) $values['GEOAPIFY_GEOCODING_URL']) === '') {
            throw new ConfigException('MISSING_KEY:GEOAPIFY_GEOCODING_URL');
        }
        $url = trim((string) $values['GEOAPIFY_GEOCODING_URL']);
        if (filter_var($url, FILTER_VALIDATE_URL) === false || strpos($url, 'https://') !== 0) {
            throw new ConfigException('INVALID_KEY:GEOAPIFY_GEOCODING_URL');
        }

        $placesUrl = self::DEFAULT_PLACES_URL;
        if (array_key_exists('GEOAPIFY_PLACES_URL', $values) && trim((string) $values['GEOAPIFY_PLACES_URL']) !== '') {
            $placesUrl = trim((string) $values['GEOAPIFY_PLACES_URL']);
            if (filter_var($placesUrl, FILTER_VALIDATE_URL) === false || strpos($placesUrl, 'https://') !== 0) {
                throw new ConfigException('INVALID_KEY:GEOAPIFY_PLACES_URL');
            }
        }

        $limit = 8;
        if (array_key_exists('GEOAPIFY_RESULT_LIMIT', $values) && trim((string) $values['GEOAPIFY_RESULT_LIMIT']) !== '') {
            $parsed = filter_var(
                trim((string) $values['GEOAPIFY_RESULT_LIMIT']),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 100]]
            );
            if ($parsed === false) {
                throw new ConfigException('INVALID_KEY:GEOAPIFY_RESULT_LIMIT');
            }
            $limit = $parsed;
        }

        return [
            'GEOAPIFY_API_KEY' => $apiKey,
            'GEOAPIFY_GEOCODING_URL' => $url,
            'GEOAPIFY_PLACES_URL' => $placesUrl,
            'GEOAPIFY_RESULT_LIMIT' => $limit,
        ];
    }
}
