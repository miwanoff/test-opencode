<?php

declare(strict_types=1);

/**
 * Pure mapping helpers for the city-search capability.
 * No provider calls, no I/O, no secrets.
 */
final class CitySearch
{
    /**
     * Geoapify documents `city` in its result_type enum; `town` is not documented.
     * Extend this list only after verification task 1.2 confirms another value.
     */
    private const DEFAULT_VALID_TYPES = ['city'];

    public static function normalizeName(string $raw): string
    {
        return trim($raw);
    }

    public static function validResultTypes(): array
    {
        return self::DEFAULT_VALID_TYPES;
    }

    /**
     * Keep only results with a confirmed populated-place result_type.
     * Accepts both `format=json` rows and GeoJSON features.
     */
    public static function filterValid(array $results): array
    {
        $valid = [];

        foreach ($results as $index => $result) {
            $props = self::properties($result);
            if ($props === null) {
                continue;
            }

            $type = isset($props['result_type']) && is_string($props['result_type'])
                ? $props['result_type']
                : '';
            if (!in_array($type, self::DEFAULT_VALID_TYPES, true)) {
                continue;
            }

            $placeId = isset($props['place_id']) && is_string($props['place_id'])
                ? $props['place_id']
                : '';
            if ($placeId === '') {
                $placeId = 'result-' . $index;
            }

            $valid[] = [
                'source_index' => $index,
                'place_id' => $placeId,
                'name' => self::text($props, ['name', 'city']),
                'country' => self::text($props, ['country']),
                'region' => self::text($props, ['state', 'county']),
                'lat' => $props['lat'] ?? null,
                'lon' => $props['lon'] ?? null,
                'result_type' => $type,
            ];
        }

        return $valid;
    }

    public static function dataSourceAttribution(array $payload): string
    {
        foreach ($payload['results'] ?? [] as $result) {
            $props = self::properties($result);
            if ($props === null) {
                continue;
            }
            $source = $props['datasource'] ?? null;
            if (is_array($source)
                && isset($source['attribution'])
                && is_string($source['attribution'])
                && $source['attribution'] !== ''
            ) {
                return $source['attribution'];
            }
        }

        return '';
    }

    private static function properties($result): ?array
    {
        if (!is_array($result)) {
            return null;
        }
        if (isset($result['properties']) && is_array($result['properties'])) {
            return $result['properties'];
        }

        return $result;
    }

    private static function text(array $props, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($props[$key]) && is_string($props[$key]) && $props[$key] !== '') {
                return $props[$key];
            }
        }

        return '';
    }
}
