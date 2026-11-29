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
     * @return array{results: array} Provider payload with a `results` array.
     * @throws RuntimeException When places cannot be returned.
     */
    public function search(array $city): array;
}
