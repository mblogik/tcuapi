<?php

namespace MBLogik\TCUAPIClient\Http;

/**
 * Minimal HTTP response abstraction to decouple from concrete clients.
 */
interface HttpResponseInterface
{
    public function getStatusCode(): int;

    /**
     * @return array<string,string|string[]>
     */
    public function getHeaders(): array;

    public function getBody(): string;
}

