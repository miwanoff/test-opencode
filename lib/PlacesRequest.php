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

    public static function initial(): array
    {
        return [
            'status' => self::IDLE,
            'rows' => [],
            'selected' => null,
            'attribution' => '',
            'retry' => false,
            'city_id' => '',
        ];
    }

    public static function error(string $cityId = ''): array
    {
        return [
            'status' => self::ERROR,
            'rows' => [],
            'selected' => null,
            'attribution' => '',
            'retry' => true,
            'city_id' => $cityId,
        ];
    }

    /**
     * @param PlaceProvider $provider Active provider (mock or live).
     * @param array $city The stored chosen city row.
     * @return array Session-ready places state.
     */
    public static function perform(PlaceProvider $provider, array $city): array
    {
        $cityId = (string) ($city['place_id'] ?? '');

        try {
            $payload = $provider->search($city);
        } catch (RuntimeException $e) {
            return self::error($cityId);
        }

        $rows = PlacesList::map($payload);
        $empty = $rows === [];

        return [
            'status' => $empty ? self::EMPTY : self::READY,
            'rows' => $rows,
            'selected' => null,
            'attribution' => PlacesList::dataSourceAttribution($payload),
            'retry' => $empty,
            'city_id' => $cityId,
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
}
