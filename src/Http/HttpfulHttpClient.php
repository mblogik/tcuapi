<?php

namespace MBLogik\TCUAPIClient\Http;

use Httpful\Exception\ConnectionErrorException;
use Httpful\Request;
use Httpful\Response;
use MBLogik\TCUAPIClient\Exceptions\NetworkException;
use MBLogik\TCUAPIClient\Exceptions\TCUAPIException;

/**
 * Default Httpful-based implementation of the HTTP client abstraction.
 */
class HttpfulHttpClient implements HttpClientInterface
{
    /**
     * @var int Timeout in seconds
     */
    private int $timeout;

    public function __construct(int $timeout)
    {
        $this->timeout = $timeout;

        // Configure Httpful defaults for XML.
        Request::init()
            ->sendsType('application/xml')
            ->expectsType('application/xml')
            ->timeout($this->timeout);
    }

    public function sendRequest(string $method, string $url, array $headers = [], ?string $body = null): HttpResponseInterface
    {
        try {
            $httpMethod = strtoupper($method);

            /** @var Request $request */
            $request = Request::$httpMethod($url)
                ->addHeaders($headers);

            if ($body !== null) {
                $request = $request->body($body);
            }

            /** @var Response $response */
            $response = $request->send();

            if ($response->hasErrors()) {
                throw new TCUAPIException(
                    'API Error: ' . ($response->body ?? 'Unknown error'),
                    $response->code
                );
            }

            return new HttpfulHttpResponse($response);
        } catch (ConnectionErrorException $e) {
            throw new NetworkException('Connection failed: ' . $e->getMessage(), 0, $e);
        }
    }
}

