<?php

/**
 * TCU API Client - Validation Exception
 * 
 * Exception class for validation-related errors in the TCU API Client.
 * Handles validation failures with detailed error information
 * for request data validation and field-level error reporting.
 * 
 * @package    MBLogik\TCUAPIClient\Exceptions
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Exception class for validation errors with detailed error information
 */

namespace MBLogik\TCUAPIClient\Exceptions;

class ValidationException extends TCUAPIException
{
    private array $errors = [];

    public function __construct(string $message = "Validation failed", array $errors = [], int $code = 422, ?\Throwable $previous = null, array $context = [])
    {
        parent::__construct(self::describe($message, $errors), $code, $previous, $context);
        $this->errors = $errors;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Fold the individual failures into the exception message.
     *
     * Callers overwhelmingly log or surface getMessage() alone, and a bare
     * "Validation failed" tells nobody which field was at fault — the detail
     * used to be reachable only through getErrors(), so submission logs
     * recorded an unactionable summary. The errors are appended here while
     * getErrors() keeps returning them individually for programmatic use.
     *
     * @param  list<string>  $errors
     */
    private static function describe(string $message, array $errors): string
    {
        $errors = array_values(array_filter(array_map(
            static fn (mixed $error): string => trim((string) $error),
            $errors
        ), static fn (string $error): bool => $error !== ''));

        if ($errors === []) {
            return $message;
        }

        return $message . ': ' . implode('; ', $errors);
    }
}