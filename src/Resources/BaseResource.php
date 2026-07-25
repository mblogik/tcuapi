<?php

/**
 * TCU API Client - Base Resource Class
 *
 * Abstract base class for all resource classes in the TCU API Client.
 * Provides common functionality for making HTTP requests and handling
 * communication with the TCU API endpoints.
 *
 * @package    MBLogik\TCUAPIClient\Resources
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 *
 * @purpose    Abstract base class for all resource classes with common HTTP functionality
 */

namespace MBLogik\TCUAPIClient\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Support\EndpointSpec;

abstract class BaseResource
{
    protected TCUAPIClient $client;

    public function __construct(TCUAPIClient $client)
    {
        $this->client = $client;
    }

    protected function post(string $endpoint, array $data = []): array
    {
        return $this->client->makeRequest($endpoint, $data, 'POST');
    }

    protected function get(string $endpoint, array $data = []): array
    {
        return $this->client->makeRequest($endpoint, $data, 'GET');
    }

    /**
     * Post a single-record endpoint, checking the spec's mandatory fields first.
     *
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     *
     * @throws ValidationException when a mandatory field is missing or blank
     */
    protected function postRecord(string $endpoint, array $parameters): array
    {
        $missing = EndpointSpec::missingMandatoryFields($endpoint, $parameters);

        if ($missing !== []) {
            throw new ValidationException(
                sprintf('Missing mandatory field(s) for %s', self::describe($endpoint)),
                array_map(
                    static fn (string $field): string => "Missing mandatory field '{$field}'",
                    $missing,
                ),
            );
        }

        return $this->post($endpoint, $parameters);
    }

    /**
     * Post a bulk endpoint as one repeated <RequestParameters> block per record.
     *
     * TCU expects N sibling <RequestParameters> elements inside a single
     * <Request>. Passing a nested collection element instead (for example
     * `['students' => [...]]`) produces XML TCU cannot read.
     *
     * @param  list<array<string, mixed>>  $records
     * @return array<string, mixed>
     *
     * @throws ValidationException when the list is empty, malformed, or any
     *                             record is missing a mandatory field
     */
    protected function postRecords(string $endpoint, array $records): array
    {
        if ($records === []) {
            throw new ValidationException(
                sprintf('No records supplied for %s', self::describe($endpoint)),
                ['At least one record is required'],
            );
        }

        // A single associative record is a common and harmless caller mistake.
        if (! array_is_list($records)) {
            $records = [$records];
        }

        $errors = [];

        foreach ($records as $index => $record) {
            if (! is_array($record)) {
                $errors[] = "Record at index {$index} must be an array";

                continue;
            }

            foreach (EndpointSpec::missingMandatoryFields($endpoint, $record) as $field) {
                $errors[] = "Record at index {$index}: missing mandatory field '{$field}'";
            }
        }

        if ($errors !== []) {
            throw new ValidationException(
                sprintf('Validation failed for %s', self::describe($endpoint)),
                $errors,
            );
        }

        return $this->post($endpoint, array_values($records));
    }

    /**
     * Human-readable endpoint label including its spec section, for errors.
     */
    private static function describe(string $endpoint): string
    {
        $section = EndpointSpec::section($endpoint);

        return $section === null ? $endpoint : "{$endpoint} (spec {$section})";
    }
}
