<?php

namespace MBLogik\TCUAPIClient\Http;

use MBLogik\TCUAPIClient\Exceptions\NetworkException;

/**
 * Default HTTP client implementation using PHP's stream context.
 *
 * This keeps the library free of external HTTP client dependencies.
 */
class NativeHttpClient implements HttpClientInterface
{
    /**
     * Timeout in seconds.
     */
    private int $timeout;

    public function __construct(int $timeout = 30)
    {
        $this->timeout = $timeout;
    }

    public function sendRequest(string $method, string $url, array $headers = [], ?string $body = null): HttpResponseInterface
    {
        $method = strtoupper($method);

        $headerLines = [];
        foreach ($headers as $name => $value) {
            if (is_array($value)) {
                foreach ($value as $v) {
                    $headerLines[] = sprintf('%s: %s', $name, $v);
                }
            } else {
                $headerLines[] = sprintf('%s: %s', $name, $value);
            }
        }

        $contextOptions = [
            'http' => [
                'method'        => $method,
                'header'        => implode("\r\n", $headerLines),
                'content'       => $body ?? '',
                'ignore_errors' => true, // allow reading 4xx/5xx bodies
                'timeout'       => $this->timeout,
            ],
        ];

        $context = stream_context_create($contextOptions);

        $responseBody = @file_get_contents($url, false, $context);

        if ($responseBody === false) {
            $error = error_get_last();
            throw new NetworkException('HTTP request failed: ' . ($error['message'] ?? 'unknown error'));
        }

        // Parse response headers and status code from $http_response_header
        $rawHeaders = $http_response_header ?? [];
        [$statusCode, $headersArray] = $this->parseResponseHeaders($rawHeaders);

        return new NativeHttpResponse($statusCode, $headersArray, $responseBody);
    }

    /**
     * @param array<int,string> $rawHeaders
     * @return array{0:int,1:array<string,string|string[]>}
     */
    private function parseResponseHeaders(array $rawHeaders): array
    {
        $statusCode = 0;
        $headers = [];

        foreach ($rawHeaders as $index => $line) {
            if ($index === 0) {
                // e.g. HTTP/1.1 200 OK
                if (preg_match('#HTTP/\d\.\d\s+(\d{3})#', $line, $matches)) {
                    $statusCode = (int) $matches[1];
                }
                continue;
            }

            if (strpos($line, ':') === false) {
                continue;
            }

            [$name, $value] = array_map('trim', explode(':', $line, 2));
            $normalized = strtolower($name);

            if (isset($headers[$normalized])) {
                if (is_array($headers[$normalized])) {
                    $headers[$normalized][] = $value;
                } else {
                    $headers[$normalized] = [$headers[$normalized], $value];
                }
            } else {
                $headers[$normalized] = $value;
            }
        }

        return [$statusCode, $headers];
    }
}

