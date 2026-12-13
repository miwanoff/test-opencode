<?php

declare(strict_types=1);

require_once __DIR__ . '/ConfigLoader.php';

/**
 * Server-side client for the Geoapify Places API.
 *
 * The API key is added only to the outgoing URL. It is never returned by
 * requestParameters() and never included in exception messages.
 * One search issues exactly one request; no cache or retry buffer is kept.
 */
final class GeoapifyPlacesClient
{
    private string $apiKey;
    private string $endpoint;
    private string $categories;
    private int $radius;
    private int $limit;
    private $transport;

    /**
     * @param array $config Settings returned by config.php.
     * @param array $defaults Non-secret query defaults from settings.php.
     * @param callable|null $transport Test seam: receives the URL, returns a raw response body.
     */
    public function __construct(array $config, array $defaults, ?callable $transport = null)
    {
        $this->apiKey = (string) ($config['GEOAPIFY_API_KEY'] ?? '');
        $this->endpoint = (string) ($config['GEOAPIFY_PLACES_URL'] ?? ConfigLoader::DEFAULT_PLACES_URL);
        $this->categories = (string) ($defaults['PLACES_CATEGORIES'] ?? '');
        $this->radius = (int) ($defaults['PLACES_RADIUS'] ?? 0);
        $this->limit = (int) ($defaults['PLACES_LIMIT'] ?? 0);
        $this->transport = $transport;
    }

    /**
     * Request parameters safe to inspect in tests and diagnostics: no credential.
     *
     * @param int|null $radiusMeters Requested radius, or null for the settings default.
     * @param int|null $limit Requested result count, or null for the settings default.
     */
    public function requestParameters(array $city, ?int $radiusMeters = null, ?int $limit = null): array
    {
        $resolvedLimit = $limit ?? $this->limit;

        return [
            'categories' => $this->categories,
            'filter' => $this->circleFilter($city, $radiusMeters ?? $this->radius, $resolvedLimit),
            'limit' => $resolvedLimit,
        ];
    }

    private function circleFilter(array $city, int $radius, int $limit): string
    {
        if ($radius < 1 || $limit < 1 || $this->categories === '') {
            throw new RuntimeException('Invalid places query defaults.');
        }

        $lat = $city['lat'] ?? null;
        $lon = $city['lon'] ?? null;
        if (!is_numeric($lat) || !is_numeric($lon)) {
            throw new RuntimeException('Chosen city has no coordinates.');
        }

        return 'circle:' . (string) (float) $lon . ',' . (string) (float) $lat . ',' . $radius;
    }

    private function buildUrl(array $city, ?int $radiusMeters, ?int $limit): string
    {
        $params = $this->requestParameters($city, $radiusMeters, $limit);
        $params['apiKey'] = $this->apiKey;

        return $this->endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param int|null $radiusMeters Requested radius, or null for the settings default.
     * @param int|null $limit Requested result count, or null for the settings default.
     * @return array Decoded provider payload with a normalized `results` array.
     * @throws RuntimeException On transport, HTTP, payload or query failure.
     */
    public function search(array $city, ?int $radiusMeters = null, ?int $limit = null): array
    {
        $body = $this->fetch($this->buildUrl($city, $radiusMeters, $limit));
        $decoded = json_decode($body, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid provider payload.');
        }
        $results = $decoded['results'] ?? $decoded['features'] ?? null;
        if (!is_array($results)) {
            throw new RuntimeException('Invalid provider payload.');
        }

        return ['results' => $results];
    }

    private function fetch(string $url): string
    {
        if ($this->transport !== null) {
            return (string) ($this->transport)($url);
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\n",
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new RuntimeException('Provider request failed.');
        }

        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $line) {
                if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $matches) === 1) {
                    $status = (int) $matches[1];
                }
            }
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Provider returned an error.');
        }

        return $body;
    }
}
