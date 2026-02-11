<?php

namespace MBLogik\TCUAPIClient\Http;

use Httpful\Response;

class HttpfulHttpResponse implements HttpResponseInterface
{
    private Response $response;

    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    public function getStatusCode(): int
    {
        return $this->response->code;
    }

    public function getHeaders(): array
    {
        return $this->response->headers;
    }

    public function getBody(): string
    {
        // Httpful may return different body types; we normalize to string.
        if (is_string($this->response->body)) {
            return $this->response->body;
        }

        if ($this->response->raw_body !== null) {
            return (string)$this->response->raw_body;
        }

        return (string)$this->response->body;
    }
}

