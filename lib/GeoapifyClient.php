<?php

declare(strict_types=1);

/**
 * Server-side client for the Geoapify Forward Geocoding API.
 *
 * The API key is added only to the outgoing URL. It is never returned by
 * requestParameters() and never included in exception messages.
 *
 * Free-plan limits: 3,000 credits/day, up to 5 requests/second, 1 request = 1 credit.
 * One search issues exactly one request; no cache or retry buffer is kept.
 */
final class GeoapifyClient
{
    private string $apiKey;
    private string $endpoint;
    private int $limit;
    private $transport;

    /**
     * @param array $config Settings returned by config.php.
     * @param callable|null $transport Test seam: receives the URL, returns a raw response body.
     */
    public function __construct(array $config, ?callable $transport = null)
    {
        $this->apiKey = (string) $config['GEOAPIFY_API_KEY'];
        $this->endpoint = (string) $config['GEOAPIFY_GEOCODING_URL'];
        $this->limit = (int) $config['GEOAPIFY_RESULT_LIMIT'];
        $this->transport = $transport;
    }

    /**
     * Request parameters safe to inspect in tests and diagnostics: no credential.
     */
    public function requestParameters(string $name): array
    {
        return [
            'text' => $name,
            'type' => 'city',
            'limit' => $this->limit,
            'format' => 'json',
            'bias' => 'countrycode:none',
        ];
    }

    private function buildUrl(string $name): string
    {
        $params = $this->requestParameters($name);
        $params['apiKey'] = $this->apiKey;

        return $this->endpoint . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array Decoded provider payload.
     * @throws RuntimeException On transport, HTTP or payload failure.
     */
    public function search(string $name): array
    {
        $body = $this->fetch($this->buildUrl($name));
        $decoded = json_decode($body, true);

        if (!is_array($decoded) || !isset($decoded['results']) || !is_array($decoded['results'])) {
            throw new RuntimeException('Invalid provider payload.');
        }

        return $decoded;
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
