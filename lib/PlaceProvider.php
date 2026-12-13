<?php

declare(strict_types=1);

/**
 * Common contract for interesting-places data sources.
 *
 * Implementations accept the already chosen city row and return the same
 * Geoapify Places-shaped internal payload: ['results' => [...]] with a place
 * identifier, name, categories, short information, coordinates and optional
 * datasource attribution. Display logic consumes only that shape.
 */
interface PlaceProvider
{
    /**
     * @param array $city Chosen city row retained by the city-search handoff.
     * @param int|null $radiusMeters Requested search radius, or null for the settings default.
     * @param int|null $limit Requested result count, or null for the settings default.
     * @return array{results: array} Provider payload with a `results` array.
     * @throws RuntimeException When places cannot be returned.
     */
    public function search(array $city, ?int $radiusMeters = null, ?int $limit = null): array;
}
