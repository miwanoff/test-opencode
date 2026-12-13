<?php

declare(strict_types=1);

require_once __DIR__ . '/PlaceProvider.php';
require_once __DIR__ . '/PlacesList.php';

/**
 * Pure state transitions for the places step.
 *
 * The active provider decides where data comes from. A failed provider always
 * produces the explicit error state; no fixture or cached list is substituted.
 * The same state array is stored in the session and consumed by the renderer.
 */
final class PlacesRequest
{
    public const IDLE = 'idle';
    public const READY = 'ready';
    public const EMPTY = 'empty';
    public const ERROR = 'error';

    public static function initial(int $radiusMeters = 0, int $limit = 0): array
    {
        return [
            'status' => self::IDLE,
            'rows' => [],
            'selected' => null,
            'filter' => '',
            'attribution' => '',
            'retry' => false,
            'city_id' => '',
            'radius' => $radiusMeters,
            'limit' => $limit,
        ];
    }

    public static function error(string $cityId = '', int $radiusMeters = 0, int $limit = 0): array
    {
        return [
            'status' => self::ERROR,
            'rows' => [],
            'selected' => null,
            'filter' => '',
            'attribution' => '',
            'retry' => true,
            'city_id' => $cityId,
            'radius' => $radiusMeters,
            'limit' => $limit,
        ];
    }

    /**
     * @param PlaceProvider $provider Active provider (mock or live).
     * @param array $city The stored chosen city row.
     * @param int $radiusMeters Search radius used for this request.
     * @param int $limit Result count used for this request.
     * @return array Session-ready places state.
     */
    public static function perform(PlaceProvider $provider, array $city, int $radiusMeters = 0, int $limit = 0): array
    {
        $cityId = (string) ($city['place_id'] ?? '');

        try {
            $payload = $provider->search($city, $radiusMeters > 0 ? $radiusMeters : null, $limit > 0 ? $limit : null);
        } catch (RuntimeException $e) {
            return self::error($cityId, $radiusMeters, $limit);
        }

        $rows = PlacesList::map($payload);
        $empty = $rows === [];

        return [
            'status' => $empty ? self::EMPTY : self::READY,
            'rows' => $rows,
            'selected' => null,
            'filter' => '',
            'attribution' => PlacesList::dataSourceAttribution($payload),
            'retry' => $empty,
            'city_id' => $cityId,
            'radius' => $radiusMeters,
            'limit' => $limit,
        ];
    }

    /**
     * Keep selection within the currently returned rows. A stale identifier
     * cannot reveal a selection from an earlier city or result set.
     */
    public static function select(array $state, string $placeId): array
    {
        if (($state['status'] ?? self::IDLE) !== self::READY || $placeId === '') {
            return $state;
        }

        foreach ($state['rows'] ?? [] as $row) {
            if (($row['place_id'] ?? '') === $placeId) {
                $state['selected'] = $placeId;

                return $state;
            }
        }

        return $state;
    }

    /**
     * Apply a category filter to an already loaded result set. Only an offered
     * category (or the empty show-all value) is accepted, and a selection that
     * no longer matches the filter is cleared so its details cannot linger.
     *
     * @param array $state Current places state.
     * @param string $filter Selected category value or an empty string for all.
     * @param array $allowed Ordered category values offered by the UI.
     * @return array Updated places state.
     */
    public static function filter(array $state, string $filter, array $allowed): array
    {
        if (($state['status'] ?? self::IDLE) !== self::READY) {
            return $state;
        }

        $filter = trim($filter);
        if ($filter !== '' && !in_array($filter, $allowed, true)) {
            return $state;
        }

        $state['filter'] = $filter;

        $selected = $state['selected'] ?? null;
        if ($filter !== '' && $selected !== null) {
            $row = PlacesList::findSelected($state['rows'] ?? [], (string) $selected);
            if ($row === null || !PlacesList::matchesCategory($row, $filter)) {
                $state['selected'] = null;
            }
        }

        return $state;
    }
}
