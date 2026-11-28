<?php

declare(strict_types=1);

/**
 * Common contract for city-data sources.
 *
 * Implementations return the same Geoapify-shaped internal payload so the
 * existing mapper, UI states and selected-city handoff remain unchanged.
 */
interface CityProvider
{
    /**
     * @return array{results: array} Provider payload with a `results` array.
     * @throws RuntimeException When data cannot be returned.
     */
    public function search(string $name): array;
}
