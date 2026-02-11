<?php

namespace MBLogik\TCUAPIClient\Tests\Support;

use MBLogik\TCUAPIClient\Http\HttpClientInterface;
use MBLogik\TCUAPIClient\Http\HttpResponseInterface;

/**
 * Test double for HttpClientInterface that captures outgoing requests
 * and returns configurable fake XML responses.
 */
class FakeHttpClient implements HttpClientInterface
{
    /**
     * @var array<int,array{method:string,url:string,headers:array,body:?string}>
     */
    public array $requests = [];

    /**
     * @var array<string,array{status:int,body:string,headers:array}>
     */
    private array $responsesByPath = [];

    /**
     * Configure a fake response for a given path.
     *
     * @param string $path   e.g. "/applicants/checkStatus"
     * @param string $body   Raw XML body to return
     * @param int    $status HTTP status code
     * @param array  $headers Optional headers
     */
    public function addResponse(string $path, string $body, int $status = 200, array $headers = []): void
    {
        $this->responsesByPath[$path] = [
            'status' => $status,
            'body' => $body,
            'headers' => $headers,
        ];
    }

    public function sendRequest(string $method, string $url, array $headers = [], ?string $body = null): HttpResponseInterface
    {
        $this->requests[] = [
            'method' => strtoupper($method),
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
        ];

        $path = parse_url($url, PHP_URL_PATH) ?: '/';

        $response = $this->responsesByPath[$path] ?? [
            'status' => 200,
            'body' => '<Response><ResponseParameters><StatusCode>200</StatusCode></ResponseParameters></Response>',
            'headers' => [],
        ];

        return new class($response['status'], $response['body'], $response['headers']) implements HttpResponseInterface {
            private int $status;
            private string $body;
            /** @var array<string,string|string[]> */
            private array $headers;

            /**
             * @param array<string,string|string[]> $headers
             */
            public function __construct(int $status, string $body, array $headers = [])
            {
                $this->status = $status;
                $this->body = $body;
                $this->headers = $headers;
            }

            public function getStatusCode(): int
            {
                return $this->status;
            }

            public function getHeaders(): array
            {
                return $this->headers;
            }

            public function getBody(): string
            {
                return $this->body;
            }
        };
    }
}

