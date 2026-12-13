<?php

declare(strict_types=1);

require_once __DIR__ . '/PlaceProvider.php';
require_once __DIR__ . '/GeoapifyPlacesClient.php';

/**
 * Live adapter: delegates to the Places client without changing its logic.
 */
final class GeoapifyPlacesProvider implements PlaceProvider
{
    private GeoapifyPlacesClient $client;

    public function __construct(array $config, array $defaults, ?callable $transport = null)
    {
        $this->client = new GeoapifyPlacesClient($config, $defaults, $transport);
    }

    public function search(array $city, ?int $radiusMeters = null, ?int $limit = null): array
    {
        return $this->client->search($city, $radiusMeters, $limit);
    }
}
