<?php

declare(strict_types=1);

/**
 * TCU API Client - Admission Resource Session 1 Unit Tests
 *
 * Unit tests for spec 3.4 (Confirm Applicant Selection) and 3.5 (Unconfirm
 * Admission) on AdmissionResource.
 *
 * The previous revision treated unconfirm()'s second argument as a free-text
 * reason and expected a "Reason for unconfirming is required" rule. Spec 3.5
 * takes a ConfirmationCode — the literal string "REJECT" releases a previously
 * confirmed admission — and defines no reason field. The fixtures also used
 * index numbers like 'S0123456789', which the client correctly rejects.
 *
 * @package    MBLogik\TCUAPIClient\Tests\Unit\Resources
 * @license    MIT
 */

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\AdmissionResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

class AdmissionResourceSession1Test extends TestCase
{
    private const F4_INDEX = 'S0123/0001/2023';

    private const CONFIRMATION_CODE = 'CONF123456';

    private AdmissionResource $resource;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
        $this->resource = $client->admissions();
    }

    private function respondTo(string $path, string $statusCode, string $description): void
    {
        $this->http->addResponse(
            $path,
            '<Response><ResponseParameters><f4indexno>'.self::F4_INDEX.'</f4indexno>'
            .'<StatusCode>'.$statusCode.'</StatusCode>'
            .'<StatusDescription>'.$description.'</StatusDescription>'
            .'</ResponseParameters></Response>'
        );
    }

    /* ---------------------------------------------------------------- 3.4 */

    public function testConfirmAdmissionWithValidData(): void
    {
        $this->respondTo('/admission/confirm', '212', 'CONFIRMED SUCCESSFUL');

        $response = $this->resource->confirm(self::F4_INDEX, self::CONFIRMATION_CODE);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringEndsWith('/admission/confirm', (string) $this->http->requests[0]['url']);
        $this->assertStringContainsString('<f4indexno>'.self::F4_INDEX.'</f4indexno>', $body);
        $this->assertStringContainsString('<ConfirmationCode>'.self::CONFIRMATION_CODE.'</ConfirmationCode>', $body);
        $this->assertSame('212', (string) $response->getStatusCode());
    }

    public function testConfirmAdmissionSuccessResponseStructure(): void
    {
        $this->respondTo('/admission/confirm', '212', 'CONFIRMED SUCCESSFUL');

        $response = $this->resource->confirm(self::F4_INDEX, self::CONFIRMATION_CODE);

        $this->assertSame(self::CONFIRMATION_CODE, $response->getConfirmationCode());
    }

    public function testConfirmAdmissionWithLongConfirmationCode(): void
    {
        $longCode = str_repeat('A1', 12);

        $this->resource->confirm(self::F4_INDEX, $longCode);

        $this->assertStringContainsString(
            '<ConfirmationCode>'.$longCode.'</ConfirmationCode>',
            (string) $this->http->requests[0]['body']
        );
    }

    public function testConfirmAdmissionWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->confirm('invalid_f4', self::CONFIRMATION_CODE);
    }

    public function testConfirmAdmissionWithInvalidConfirmationCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid confirmation code format');

        $this->resource->confirm(self::F4_INDEX, 'has spaces');
    }

    public function testConfirmAdmissionWithEmptyConfirmationCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid confirmation code format');

        $this->resource->confirm(self::F4_INDEX, '');
    }

    public function testConfirmAdmissionSendsNothingWhenValidationFails(): void
    {
        try {
            $this->resource->confirm('invalid_f4', '');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertCount(2, $e->getErrors());
        }

        $this->assertSame([], $this->http->requests);
    }

    /* ---------------------------------------------------------------- 3.5 */

    public function testUnconfirmAdmissionWithValidData(): void
    {
        $this->respondTo('/admission/unconfirm', '218', 'UN-CONFIRMED SUCCESSFULLY');

        $result = $this->resource->unconfirm(self::F4_INDEX, self::CONFIRMATION_CODE);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringEndsWith('/admission/unconfirm', (string) $this->http->requests[0]['url']);
        $this->assertStringContainsString('<ConfirmationCode>'.self::CONFIRMATION_CODE.'</ConfirmationCode>', $body);
        $this->assertSame('218', (string) $result['ResponseParameters']['StatusCode']);
    }

    /**
     * Spec 3.5 releases a confirmed admission by sending the literal code
     * "REJECT" in the ConfirmationCode field.
     */
    public function testUnconfirmAdmissionAcceptsTheRejectSentinel(): void
    {
        $this->resource->unconfirm(self::F4_INDEX, 'REJECT');

        $this->assertStringContainsString(
            '<ConfirmationCode>REJECT</ConfirmationCode>',
            (string) $this->http->requests[0]['body']
        );
    }

    public function testUnconfirmAdmissionSuccessResponseStructure(): void
    {
        $this->respondTo('/admission/unconfirm', '218', 'UN-CONFIRMED SUCCESSFULLY');

        $result = $this->resource->unconfirm(self::F4_INDEX, self::CONFIRMATION_CODE);

        $this->assertArrayHasKey('ResponseParameters', $result);
        $this->assertSame(self::F4_INDEX, $result['ResponseParameters']['f4indexno']);
    }

    public function testUnconfirmAdmissionWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->unconfirm('invalid_f4', self::CONFIRMATION_CODE);
    }

    public function testUnconfirmAdmissionWithEmptyConfirmationCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid confirmation code format');

        $this->resource->unconfirm(self::F4_INDEX, '');
    }

    public function testUnconfirmAdmissionWithWhitespaceOnlyConfirmationCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid confirmation code format');

        $this->resource->unconfirm(self::F4_INDEX, '   ');
    }

    public function testUnconfirmAdmissionSendsNoInventedFields(): void
    {
        $this->resource->unconfirm(self::F4_INDEX, self::CONFIRMATION_CODE);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertSame(1, substr_count($body, '<RequestParameters>'));
        $this->assertStringNotContainsString('<reason>', $body);
        $this->assertStringNotContainsString('<operation>', $body);
    }
}
