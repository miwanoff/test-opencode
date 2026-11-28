<?php

declare(strict_types=1);

require_once __DIR__ . '/CityProvider.php';
require_once __DIR__ . '/GeoapifyClient.php';

/**
 * Live adapter: delegates to the existing client without changing its logic.
 */
final class GeoapifyProvider implements CityProvider
{
    private GeoapifyClient $client;

    public function __construct(array $config, ?callable $transport = null)
    {
        $this->client = new GeoapifyClient($config, $transport);
    }

    public function search(string $name): array
    {
        return $this->client->search($name);
    }
}
