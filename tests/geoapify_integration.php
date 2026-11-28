<?php

declare(strict_types=1);

// Keep PHP's own diagnostics out of stdout/stderr and the error log. All output
// below is curated explicitly, so suppressed I/O warnings must never surface.
ini_set('display_errors', '0');
ini_set('log_errors', '0');

/**
 * Manual integration check for unresolved Geoapify response assumptions.
 *
 * Run from CLI only. The script prints no API key, no full request URL and no
 * configuration values; provider-controlled diagnostics are redacted and capped.
 * It is intended to be run by the user, who owns the key.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only' . PHP_EOL);
}

// Never let PHP print a default stack trace: its arguments may contain the
// signed request URL or a provider payload.
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, 'UNEXPECTED_ERROR: ' . get_class($e) . PHP_EOL);
    exit(1);
});

require __DIR__ . '/../lib/CitySearch.php';
require __DIR__ . '/../lib/GeoapifyClient.php';

try {
    $config = require __DIR__ . '/../config.php';
    $client = new GeoapifyClient($config);
} catch (Throwable $e) {
    fwrite(STDERR, 'CONFIG_ERROR: ' . get_class($e) . PHP_EOL);
    exit(1);
}

$testCities = ['Київ', 'Львів', 'Одеса', 'Варшава', 'Мюнхен'];
$spellingGroups = [
    'Київ' => ['Київ', 'Kyiv', 'Kiev'],
    'Львів' => ['Львів', 'Lviv'],
    'Мюнхен' => ['München', 'Munich'],
];

// Retained only for redaction; these values are never printed.
$apiKey = (string) $config['GEOAPIFY_API_KEY'];
$endpoint = (string) $config['GEOAPIFY_GEOCODING_URL'];
$secretValues = array_values(array_filter(
    [$apiKey, rawurlencode($apiKey), $endpoint],
    static function (string $value): bool {
        return $value !== '';
    }
));

$redact = static function (string $value) use ($secretValues): string {
    if ($secretValues !== []) {
        $value = str_ireplace($secretValues, '[REDACTED]', $value);
    }
    $value = preg_replace('/(api[_-]?key\s*=\s*)[^\s;&,\'"]+/iu', '$1[REDACTED]', $value) ?? $value;
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? $value;

    return strlen($value) > 300 ? substr($value, 0, 300) . '…' : $value;
};

$safe = static function ($value) use ($redact): string {
    if (!is_scalar($value)) {
        return '';
    }

    $text = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? '';

    return $redact($text);
};

$field = static function (array $source, string $key) use ($safe): string {
    return isset($source[$key]) && is_scalar($source[$key]) ? $safe($source[$key]) : '';
};

$propertiesOf = static function (array $result): array {
    return isset($result['properties']) && is_array($result['properties'])
        ? $result['properties']
        : $result;
};

$describe = static function (array $result) use ($propertiesOf, $field): array {
    $props = $propertiesOf($result);
    $datasource = isset($props['datasource']) && is_array($props['datasource'])
        ? $props['datasource']
        : [];
    $rank = isset($props['rank']) && is_array($props['rank'])
        ? $props['rank']
        : [];

    return [
        'result_type' => $field($props, 'result_type'),
        'place_id' => $field($props, 'place_id'),
        'name' => $field($props, 'name') !== '' ? $field($props, 'name') : $field($props, 'city'),
        'country' => $field($props, 'country'),
        'region' => $field($props, 'state') !== '' ? $field($props, 'state') : $field($props, 'county'),
        'confidence' => $field($rank, 'confidence'),
        'attribution' => $field($datasource, 'attribution'),
    ];
};

$nameFields = static function (array $props) use ($field): string {
    $parts = [];
    foreach (['name', 'city', 'name_alt', 'names', 'alternatenames', 'formatted', 'address_line1', 'address_line2'] as $key) {
        if (isset($props[$key]) && is_scalar($props[$key])) {
            $parts[] = $key . '=' . $field($props, $key);
        }
    }

    return implode('; ', $parts);
};

$errorKind = static function (Throwable $e): string {
    $message = $e->getMessage();
    if (stripos($message, 'payload') !== false) {
        return 'PAYLOAD';
    }
    if (stripos($message, 'request') !== false) {
        return 'TRANSPORT';
    }
    if (stripos($message, 'returned') !== false) {
        return 'HTTP';
    }

    return 'OTHER';
};

// Stay below the documented 5 requests/second Free-plan limit.
$pause = static function (): void {
    usleep(250000);
};

$observedTypes = [];
$townSeenAnywhere = false;
$cityQueryFailures = 0;
$groupsMatched = 0;

echo 'REQUEST_PARAM_KEYS: text,type,limit,format,bias' . PHP_EOL;
echo 'NOTE: no parameter values are printed; apiKey and the full request URL are intentionally omitted.' . PHP_EOL . PHP_EOL;

foreach ($testCities as $city) {
    echo '=== CITY: ' . $safe($city) . ' ===' . PHP_EOL;

    try {
        $payload = $client->search($city);
    } catch (Throwable $e) {
        $cityQueryFailures++;
        echo 'STATUS: error' . PHP_EOL;
        echo 'ERROR_KIND: ' . $errorKind($e) . PHP_EOL . PHP_EOL;
        $pause();
        continue;
    }

    $results = isset($payload['results']) && is_array($payload['results'])
        ? $payload['results']
        : [];
    $described = [];
    $queryTypes = [];

    foreach ($results as $result) {
        $description = $describe($result);
        $described[] = $description;
        if ($description['result_type'] !== '') {
            $queryTypes[$description['result_type']] = true;
            $observedTypes[$description['result_type']] = true;
        }
        if ($description['result_type'] === 'town') {
            $townSeenAnywhere = true;
        }
    }

    $types = array_keys($queryTypes);
    sort($types);
    $placeIds = array_column($described, 'place_id');

    echo 'STATUS: ok' . PHP_EOL;
    echo 'RAW_RESULTS: ' . count($results) . PHP_EOL;
    echo 'QUERY_RESULT_TYPES: ' . implode(',', $types) . PHP_EOL;
    echo 'TOWN_SEEN: ' . (in_array('town', $types, true) ? 'yes' : 'no') . PHP_EOL;
    echo 'FILTERED_VALID_COUNT: ' . count(CitySearch::filterValid($results)) . PHP_EOL;
    echo 'DUPLICATE_PLACE_IDS: ' . (count($placeIds) !== count(array_unique($placeIds)) ? 'yes' : 'no') . PHP_EOL;

    foreach ($results as $index => $result) {
        $props = $propertiesOf($result);
        $description = $described[$index];
        echo '  [' . ($index + 1) . '] result_type=' . $description['result_type']
            . '; place_id=' . $description['place_id']
            . '; name=' . $description['name']
            . '; country=' . $description['country']
            . '; region=' . $description['region']
            . '; confidence=' . $description['confidence']
            . '; attribution=' . $description['attribution'] . PHP_EOL;
        echo '      name_fields: ' . $nameFields($props) . PHP_EOL;
        echo '      property_keys: ' . implode(',', array_map($safe, array_keys($props))) . PHP_EOL;
    }

    echo PHP_EOL;
    $pause();
}

foreach ($spellingGroups as $groupLabel => $spellings) {
    echo '=== SPELLING GROUP: ' . $safe($groupLabel) . ' ===' . PHP_EOL;
    $filteredTops = [];

    foreach ($spellings as $spelling) {
        try {
            $payload = $client->search($spelling);
        } catch (Throwable $e) {
            echo $safe($spelling) . ' | STATUS: error | ERROR_KIND: ' . $errorKind($e) . PHP_EOL;
            $pause();
            continue;
        }

        $results = isset($payload['results']) && is_array($payload['results'])
            ? $payload['results']
            : [];
        $valid = CitySearch::filterValid($results);
        $rawTop = isset($results[0]) && is_array($results[0]) ? $describe($results[0]) : null;
        $filteredTop = isset($valid[0]['place_id']) ? (string) $valid[0]['place_id'] : '';
        $filteredTops[] = $filteredTop;

        echo $safe($spelling)
            . ' | results=' . count($results)
            . ' | raw_top_type=' . ($rawTop['result_type'] ?? '')
            . ' | raw_top_place_id=' . ($rawTop['place_id'] ?? '')
            . ' | filtered_valid=' . count($valid)
            . ' | filtered_top_place_id=' . $safe($filteredTop) . PHP_EOL;
        $pause();
    }

    $present = array_values(array_filter($filteredTops, static function (string $id): bool {
        return $id !== '';
    }));
    $matched = count($present) >= 2 && count(array_unique($present)) === 1;
    if ($matched) {
        $groupsMatched++;
    }
    echo 'FILTERED_TOP_PLACE_ID_MATCH: ' . ($matched ? 'yes' : 'no') . PHP_EOL . PHP_EOL;
}

$allTypes = array_keys($observedTypes);
sort($allTypes);

echo '=== SUMMARY ===' . PHP_EOL;
echo 'CITY_QUERIES: ' . count($testCities) . PHP_EOL;
echo 'CITY_QUERY_FAILURES: ' . $cityQueryFailures . PHP_EOL;
echo 'OBSERVED_RESULT_TYPES: ' . implode(',', $allTypes) . PHP_EOL;
echo 'TOWN_SEEN_ANYWHERE: ' . ($townSeenAnywhere ? 'yes' : 'no') . PHP_EOL;
echo 'SPELLING_GROUPS_WITH_MATCH: ' . $groupsMatched . '/' . count($spellingGroups) . PHP_EOL;
echo 'DONE' . PHP_EOL;
