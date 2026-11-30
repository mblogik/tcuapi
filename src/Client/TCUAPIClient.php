<?php

/**
 * TCU API Client - Main Client Class
 *
 * This file contains the main client class for interacting with the Tanzania Commission
 * for Universities (TCU) API. It provides a comprehensive interface for all API operations
 * including applicant management, admission processing, and dashboard operations.
 *
 * @package    MBLogik\TCUAPIClient
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 *
 * @purpose    Main entry point for TCU API operations with enterprise-level features
 *             including retry logic, comprehensive error handling, and database logging.
 */

namespace MBLogik\TCUAPIClient\Client;

use MBLogik\TCUAPIClient\Config\Configuration;
use MBLogik\TCUAPIClient\Exceptions\AuthenticationException;
use MBLogik\TCUAPIClient\Exceptions\NetworkException;
use MBLogik\TCUAPIClient\Exceptions\TCUAPIException;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Http\HttpClientInterface;
use MBLogik\TCUAPIClient\Http\HttpResponseInterface;
use MBLogik\TCUAPIClient\Http\NativeHttpClient;
use MBLogik\TCUAPIClient\Http\Logger\DatabaseLogger;
use MBLogik\TCUAPIClient\Resources\AdmissionResource;
use MBLogik\TCUAPIClient\Resources\ApplicantResource;
use MBLogik\TCUAPIClient\Resources\DashboardResource;
use MBLogik\TCUAPIClient\Resources\TransferResource;



class TCUAPIClient
{
    private Configuration $config;
    private HttpClientInterface $httpClient;
    private ?DatabaseLogger $logger = null;
    private ApplicantResource $applicants;
    private AdmissionResource $admissions;
    private DashboardResource $dashboard;
    private TransferResource $transfers;

    public function __construct(Configuration $config, ?HttpClientInterface $httpClient = null)
    {
        $this->config = $config;

        // Validate configuration
        $errors = $this->config->validate();
        if (!empty($errors)) {
            throw new ValidationException("Configuration validation failed", $errors);
        }

        // Initialize database logger if enabled
        if ($this->config->isDatabaseLoggingEnabled() && $this->config->getDatabaseConfig()) {
            $this->logger = new DatabaseLogger($this->config->getDatabaseConfig());
        }
        // Initialize HTTP client (default native implementation)
        $this->httpClient = $httpClient ?? new NativeHttpClient($this->config->getTimeout());

        // Initialize resource classes
        $this->applicants = new ApplicantResource($this);
        $this->admissions = new AdmissionResource($this);
        $this->dashboard = new DashboardResource($this);
        $this->transfers = new TransferResource($this);
    }

    public function applicants(): ApplicantResource
    {
        return $this->applicants;
    }

    public function admissions(): AdmissionResource
    {
        return $this->admissions;
    }

    public function dashboard(): DashboardResource
    {
        return $this->dashboard;
    }

    public function transfers(): TransferResource
    {
        return $this->transfers;
    }

    /**
     * @param  array<string, scalar|null>  $requestElements  Elements that belong at
     *        <Request> level, as SIBLINGS emitted BEFORE the <RequestParameters>
     *        blocks. Spec 3.3 <ProgrammeAdmitted> is the case this exists for: it
     *        scopes every RequestParameters block under it, so it cannot live
     *        inside one. See generateXMLRequest().
     */
    public function makeRequest(
        string $endpoint,
        array $requestParameters = [],
        string $method = 'POST',
        array $requestElements = []
    ): array {
        $url = $this->config->getBaseUrl() . $endpoint;
        $logId = null;
        $startTime = microtime(true);

        // Generate XML request body
        $xmlBody = $this->generateXMLRequest($requestParameters, $requestElements);

        // Log request start
        if ($this->logger) {
            $logId = $this->logger->logRequest([
                'endpoint' => $endpoint,
                'method' => $method,
                'request_headers' => $this->getHeaders(),
                'request_body' => $xmlBody,
                'username' => $this->config->getUsername()
            ]);
        }

        try {
            $response = $this->executeRequest($url, $xmlBody, $method);
            $executionTime = microtime(true) - $startTime;

            // Log successful response
            if ($this->logger && $logId) {
                $this->logger->logResponse($logId, [
                    'response_code' => $response->code,
                    'response_headers' => $response->headers,
                    'response_body' => $response->body,
                    'execution_time' => $executionTime,
                    'status' => 'completed'
                ]);
            }

            return $this->processResponse($response);

        } catch (\Exception $e) {
            $executionTime = microtime(true) - $startTime;

            // Log error response
            if ($this->logger && $logId) {
                $this->logger->logResponse($logId, [
                    'response_code' => $e->getCode(),
                    'execution_time' => $executionTime,
                    'status' => 'error',
                    'error_message' => $e->getMessage()
                ]);
            }

            throw $e;
        }
    }

    /**
     * Server errors TCU returns transiently rather than as a verdict.
     *
     * A 5xx from TCU carries no ResponseParameters and no StatusCode -- it is
     * their server failing, not their answer. Measured against
     * `/admission/requestConfirmationCode` on 2026-09-08: six identical calls
     * returned 500 four times and 200 twice, the failures arriving in ~1.5s and
     * one success taking 35s. Treating that as a verdict tells an admissions
     * officer the applicant cannot be sent a code, when the truth is that TCU
     * was briefly unavailable and the same request works on the next attempt.
     *
     * 4xx is deliberately NOT here. Those are answers -- bad credentials, a
     * malformed payload, an unknown method -- and repeating them just sends the
     * same wrong request again.
     */
    private const RETRYABLE_STATUS_CODES = [500, 502, 503, 504];

    private function executeRequest(string $url, string $xmlBody, string $method): HttpResponseInterface
    {
        $attempts = 0;
        $maxAttempts = max(1, $this->config->getRetryAttempts());
        $lastStatus = null;

        while ($attempts < $maxAttempts) {
            try {
                $response = $this->httpClient->sendRequest(
                    $method,
                    $url,
                    $this->getHeaders(),
                    $xmlBody
                );

                $status = $response->getStatusCode();

                // A TRANSIENT SERVER ERROR IS NOT AN ANSWER. The retry loop used
                // to catch only thrown exceptions, and an HTTP 500 is a
                // perfectly successful exchange -- the response object comes
                // back, nothing throws, and the loop returned it on the first
                // attempt. So `retry_attempts` was configured, looked active,
                // and never once retried the failure that actually happens.
                if (! in_array($status, self::RETRYABLE_STATUS_CODES, true)) {
                    return $response;
                }

                $lastStatus = $status;
                $attempts++;

                if ($attempts >= $maxAttempts) {
                    return $response;
                }
            } catch (\Throwable $e) {
                $attempts++;
                if ($attempts >= $maxAttempts) {
                    throw new NetworkException(
                        "Connection failed after {$maxAttempts} attempts: " . $e->getMessage(),
                        0,
                        $e
                    );
                }
            }

            // Exponential backoff, shared by both retry paths.
            usleep((int) pow(2, $attempts) * 100000); // 0.2s, 0.4s, 0.8s, ...
        }

        throw new NetworkException(
            $lastStatus !== null
                ? "TCU returned HTTP {$lastStatus} on all {$maxAttempts} attempts"
                : 'Max retry attempts exceeded'
        );
    }

    private function getHeaders(): array
    {
        return [
            'Content-Type' => 'application/xml',
            'Accept' => 'application/xml',
            'User-Agent' => 'TCU-API-Client/1.0'
        ];
    }

    private function processResponse(HttpResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode === 401) {
            throw new AuthenticationException("Authentication failed. Please check your credentials.");
        }

        if ($statusCode >= 400) {
            throw new TCUAPIException(
                "API request failed with status {$statusCode}",
                $statusCode
            );
        }

        return $this->parseXMLResponse($response->getBody());
    }

    /**
     * Generate XML request body with proper TCU API format.
     *
     * Document order is <UsernameToken>, then any request-level elements, then
     * one <RequestParameters> block per record. TCU validates position, not just
     * presence: spec 3.3's own sample places <ProgrammeAdmitted> between the
     * token and the blocks, and a live probe against api.tcu.go.tz on 2026-08-21
     * returned 200 for that shape, 205 "Invalid XML Request" when the same
     * element was nested inside <RequestParameters>, and 205 again when it was
     * omitted altogether.
     *
     * @param  array<string, scalar|null>  $requestElements
     */
    private function generateXMLRequest(array $requestParameters, array $requestElements = []): string
    {
        $xml = new \DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;

        // Create root Request element
        $request = $xml->createElement('Request');
        $xml->appendChild($request);

        // Create UsernameToken element
        $usernameToken = $xml->createElement('UsernameToken');
        $request->appendChild($usernameToken);

        // Add Username
        $username = $xml->createElement('Username', $this->config->getUsername());
        $usernameToken->appendChild($username);

        // Add SessionToken
        $sessionToken = $xml->createElement('SessionToken', $this->config->getSecurityToken());
        $usernameToken->appendChild($sessionToken);

        // Request-level siblings come after the token and before the blocks they
        // scope. Emitted even when empty — an absent <ProgrammeAdmitted> is a 205,
        // and an empty one is how TCU reads "not admitted".
        foreach ($requestElements as $name => $value) {
            $request->appendChild(
                $xml->createElement((string) $name, $this->toXmlText($value, (string) $name))
            );
        }

        // A list of arrays means one <RequestParameters> block per record (bulk
        // submissions); anything else is a single block.
        if (isset($requestParameters[0]) && is_array($requestParameters[0])) {
            foreach ($requestParameters as $parameterBlock) {
                $this->appendParameterBlock($xml, $request, $parameterBlock);
            }
        } else {
            $this->appendParameterBlock($xml, $request, $requestParameters);
        }

        // Every empty element goes as an open+close pair (<Mname></Mname>), never
        // self-closed (<Mname/>). TCU's 3.19 staff endpoint answered 207 "Data
        // was not successfully submitted" to a row whose only difference from the
        // accepted ones was <Mname/> (MSTCDC, 28 Nov 2026), while every OSIM
        // submission sends <Mname></Mname> and TCU accepted it under the same
        // rules (27-30 Nov 2026). Applies to every TCU request.
        return (string) $xml->saveXML(null, LIBXML_NOEMPTYTAG);
    }

    /**
     * Append one <RequestParameters> block built from a flat field map.
     *
     * @param  array<string, mixed>  $parameters
     */
    private function appendParameterBlock(\DOMDocument $xml, \DOMElement $request, array $parameters): void
    {
        $requestParams = $xml->createElement('RequestParameters');
        $request->appendChild($requestParams);

        foreach ($parameters as $key => $value) {
            if (is_array($value)) {
                // Repeated scalar values share one element name (for example
                // several <f4indexno> in a checkStatus call).
                foreach ($value as $item) {
                    $requestParams->appendChild(
                        $xml->createElement((string) $key, $this->toXmlText($item, (string) $key))
                    );
                }

                continue;
            }

            $requestParams->appendChild(
                $xml->createElement((string) $key, $this->toXmlText($value, (string) $key))
            );
        }
    }

    /**
     * Cast a field value to escaped XML text.
     *
     * TCU request parameters are flat scalars. A nested array here means the
     * caller wrapped its records in a collection element instead of passing a
     * list of blocks — previously that surfaced as an opaque
     * `htmlspecialchars(): Argument #1 must be of type string, array given`
     * TypeError from deep inside the XML builder.
     */
    private function toXmlText(mixed $value, string $field): string
    {
        if (is_array($value)) {
            throw new TCUAPIException(sprintf(
                "Request parameter '%s' must be a scalar; got an array. Bulk endpoints "
                . 'take a list of records (one <RequestParameters> block each), not a '
                . 'single wrapper element containing them.',
                $field
            ));
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return '';
        }

        if (is_object($value) && ! method_exists($value, '__toString')) {
            throw new TCUAPIException(sprintf(
                "Request parameter '%s' must be a scalar; got %s.",
                $field,
                get_class($value)
            ));
        }

        return htmlspecialchars((string) $value);
    }

    /**
     * Parse XML response and convert to array
     */
    private function parseXMLResponse(string $xmlString): array
    {
        $documents = $this->splitXmlDocuments($xmlString);
        $first = null;

        foreach ($documents as $document) {
            $xml = simplexml_load_string($document, 'SimpleXMLElement', LIBXML_NOCDATA);

            if ($xml === false) {
                continue;
            }

            $result = json_decode(json_encode($xml), true);

            if (! is_array($result)) {
                continue;
            }

            if ($this->carriesPayload($result)) {
                return $result;
            }

            $first ??= $result;
        }

        if ($first !== null) {
            return $first;
        }

        throw new TCUAPIException("Invalid XML response received from server");
    }

    /**
     * TCU sometimes returns TWO complete XML documents in one body.
     *
     * Observed on /applicants/getConfirmed: a valid 200 listing the confirmed
     * applicants, immediately followed by a second document carrying
     * `227 Operation not allowed at the moment`:
     *
     *     ...</Response></xml><?xml version="1.0" encoding="utf-8"?>
     *     <xml><Response><ResponseParameters><StatusCode>227</StatusCode>...
     *
     * simplexml_load_string rejects the whole body for that second
     * declaration ("XML declaration allowed only at the start of the
     * document") and the applicants are lost with it. Splitting on the
     * declaration keeps the reply that has data.
     *
     * @return list<string>
     */
    private function splitXmlDocuments(string $body): array
    {
        $body = trim($body);

        if ($body === '') {
            return [];
        }

        $parts = preg_split('/(?=<\?xml\b)/i', $body, -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($parts) || $parts === []) {
            return [$body];
        }

        return array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));
    }

    /**
     * Whether a parsed document carries more than a bare status.
     *
     * The order of the concatenated documents is TCU's to choose, so the
     * document with a payload wins regardless of which came first; a
     * status-only reply is kept as the fallback so its code still surfaces.
     *
     * @param  array<string, mixed>  $result
     */
    private function carriesPayload(array $result): bool
    {
        $parameters = $result['Response']['ResponseParameters']
            ?? $result['ResponseParameters']
            ?? null;

        if (! is_array($parameters)) {
            return isset($result['Results']) || isset($result['Response']['Results']);
        }

        return array_diff(array_keys($parameters), ['StatusCode', 'StatusDescription']) !== [];
    }

    public function getConfig(): Configuration
    {
        return $this->config;
    }

    public function getLogger(): ?DatabaseLogger
    {
        return $this->logger;
    }
}
