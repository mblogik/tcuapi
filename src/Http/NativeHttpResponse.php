<?php

namespace MBLogik\TCUAPIClient\Http;

/**
 * Simple HTTP response implementation used by the built-in native client.
 */
class NativeHttpResponse implements HttpResponseInterface
{
    private int $statusCode;

    /**
     * @var array<string,string|string[]>
     */
    private array $headers;

    private string $body;

    /**
     * @param array<string,string|string[]> $headers
     */
    public function __construct(int $statusCode, array $headers, string $body)
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->body = $body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }
}

