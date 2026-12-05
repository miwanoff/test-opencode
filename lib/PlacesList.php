<?php

declare(strict_types=1);

/**
 * Pure mapping helpers for the places-list capability.
 * No provider calls, no I/O, no secrets.
 */
final class PlacesList
{
    /**
     * Convert a shared provider payload into display rows.
     * Accepts both plain result rows and GeoJSON features.
     */
    public static function map(array $payload): array
    {
        $results = $payload['results'] ?? [];
        if (!is_array($results)) {
            return [];
        }

        $rows = [];
        foreach ($results as $index => $result) {
            $props = self::properties($result);
            if ($props === null) {
                continue;
            }

            $name = self::text($props, ['name', 'formatted']);
            if ($name === '') {
                continue;
            }

            $placeId = self::text($props, ['place_id']);
            if ($placeId === '') {
                $placeId = 'result-' . $index;
            }

            $categories = self::categories($props);

            $rows[] = [
                'source_index' => $index,
                'place_id' => $placeId,
                'name' => $name,
                'category' => $categories[0] ?? '',
                'categories' => $categories,
                'info' => self::text($props, ['address_line1', 'address_line2']),
                'address_lines' => self::addressLines($props),
                'lat' => $props['lat'] ?? null,
                'lon' => $props['lon'] ?? null,
            ];
        }

        return $rows;
    }

    /**
     * Find the currently selected row in the provided row list.
     * Returns null when the id is empty, missing or belongs to an earlier list.
     */
    public static function findSelected(array $rows, ?string $placeId): ?array
    {
        if ($placeId === null || $placeId === '') {
            return null;
        }

        foreach ($rows as $row) {
            if (is_array($row) && ($row['place_id'] ?? '') === $placeId) {
                return $row;
            }
        }

        return null;
    }

    public static function dataSourceAttribution(array $payload): string
    {
        $results = $payload['results'] ?? [];
        if (!is_array($results)) {
            return '';
        }

        foreach ($results as $result) {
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

    private static function categories(array $props): array
    {
        $categories = $props['categories'] ?? [];
        if (is_string($categories)) {
            $categories = [$categories];
        }
        if (!is_array($categories)) {
            return [];
        }

        $values = [];
        foreach ($categories as $category) {
            if (is_string($category) && $category !== '') {
                $values[] = $category;
            }
        }

        return $values;
    }

    private static function addressLines(array $props): array
    {
        $lines = [];
        foreach (['address_line1', 'address_line2'] as $key) {
            if (isset($props[$key]) && is_string($props[$key]) && $props[$key] !== '') {
                $lines[] = $props[$key];
            }
        }

        return $lines;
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
