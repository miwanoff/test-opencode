<?php

declare(strict_types=1);

/**
 * Pure mapping helpers for the places-list capability.
 * No provider calls, no I/O, no secrets.
 */
final class PlacesList
{
    private const CATEGORY_LABELS = [
        'tourism.sights' => 'Пам’ятки',
        'catering.cafe' => 'Кафе',
        'catering.restaurant' => 'Ресторани',
        'leisure.park' => 'Парки',
        'entertainment.museum' => 'Музеї',
    ];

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

    /**
     * Build filter options from the configured comma-separated category list.
     * Unknown categories keep their raw value as the label.
     */
    public static function filterOptions(string $configured): array
    {
        $options = [];
        foreach (explode(',', $configured) as $value) {
            $value = trim($value);
            if ($value === '' || isset($options[$value])) {
                continue;
            }
            $options[$value] = [
                'value' => $value,
                'label' => self::categoryLabel($value),
            ];
        }

        return array_values($options);
    }

    public static function categoryLabel(string $value): string
    {
        $key = strtolower(trim($value));

        return self::CATEGORY_LABELS[$key] ?? $value;
    }

    /**
     * A row matches when one of its categories equals the filter or is a
     * subcategory of it, ignoring case. An empty filter matches every row.
     */
    public static function matchesCategory(array $row, string $filter): bool
    {
        $filter = strtolower(trim($filter));
        if ($filter === '') {
            return true;
        }

        $categories = $row['categories'] ?? [];
        if (is_string($categories)) {
            $categories = [$categories];
        }
        if (!is_array($categories)) {
            return false;
        }

        foreach ($categories as $category) {
            if (!is_string($category)) {
                continue;
            }
            $value = strtolower($category);
            if ($value === $filter || strpos($value, $filter . '.') === 0) {
                return true;
            }
        }

        return false;
    }

    public static function filterRows(array $rows, string $filter): array
    {
        $filter = trim($filter);
        if ($filter === '') {
            return $rows;
        }

        $visible = [];
        foreach ($rows as $row) {
            if (is_array($row) && self::matchesCategory($row, $filter)) {
                $visible[] = $row;
            }
        }

        return $visible;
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
