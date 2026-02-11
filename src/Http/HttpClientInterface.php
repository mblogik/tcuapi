<?php

namespace MBLogik\TCUAPIClient\Http;

/**
 * Minimal HTTP client abstraction inspired by PSR-18.
 *
 * We keep this very small so that:
 * - it is easy to implement adapters around different HTTP clients;
 * - it does not force consumers to install PSR-7/PSR-18 packages if they don't want to.
 */
interface HttpClientInterface
{
    /**
     * Send an HTTP request.
     *
     * @param string $method  HTTP method (e.g. GET, POST).
     * @param string $url     Absolute URL.
     * @param array<string,string> $headers HTTP headers.
     * @param string|null $body Request body (XML for this client).
     *
     * @return HttpResponseInterface
     */
    public function sendRequest(string $method, string $url, array $headers = [], ?string $body = null): HttpResponseInterface;
}

