<?php

declare(strict_types=1);

/**
 * TCU API Client - Dashboard Resource Session 3 Unit Tests
 *
 * Unit tests for spec 3.12 (Request Confirmation Code) and 3.13 (Cancel/Reject
 * Admission) as reached through DashboardResource's convenience aliases, which
 * forward to AdmissionResource so both entry points build the same payload.
 *
 * The previous revision used index numbers like 'S0123456789' that the client
 * correctly rejects — TCU's format is S0123/0001/2023 — and asserted a
 * "Rejection reason is required" rule. Spec 3.13 defines no reason field at
 * all, so that rule was removed; a reason may still be passed for local
 * logging but is never transmitted.
 *
 * @package    MBLogik\TCUAPIClient\Tests\Unit\Resources
 * @license    MIT
 */

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\DashboardResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

class DashboardResourceSession3Test extends TestCase
{
    private const F4_INDEX = 'S0123/0001/2023';

    private DashboardResource $resource;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
        $this->resource = $client->dashboard();
    }

    /* --------------------------------------------------------------- 3.12 */

    public function testRequestConfirmationCodeWithValidF4IndexNumber(): void
    {
        $this->http->addResponse(
            '/admission/requestConfirmationCode',
            '<Response><ResponseParameters><f4indexno>'.self::F4_INDEX.'</f4indexno>'
            .'<StatusCode>223</StatusCode><StatusDescription>CONFIRMATION CODE SENT TO EMAIL AND SMS'
            .'</StatusDescription></ResponseParameters></Response>'
        );

        $result = $this->resource->requestConfirmationCode(
            self::F4_INDEX,
            '0712345678',
            'applicant@example.ac.tz'
        );

        $this->assertStringEndsWith(
            '/admission/requestConfirmationCode',
            (string) $this->http->requests[0]['url']
        );
        $this->assertSame('223', (string) $result['ResponseParameters']['StatusCode']);
    }

    /**
     * TCU delivers the code by SMS and email, so 3.12 marks the mobile number
     * and email address mandatory alongside the index number.
     */
    public function testRequestConfirmationCodeSendsAllThreeMandatoryFields(): void
    {
        $this->resource->requestConfirmationCode(
            self::F4_INDEX,
            '0712345678',
            'applicant@example.ac.tz'
        );

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<f4indexno>'.self::F4_INDEX.'</f4indexno>', $body);
        $this->assertStringContainsString('<MobileNumber>0712345678</MobileNumber>', $body);
        $this->assertStringContainsString('<EmailAddress>applicant@example.ac.tz</EmailAddress>', $body);
        $this->assertStringNotContainsString('<operation>', $body);
    }

    public function testRequestConfirmationCodeWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->requestConfirmationCode('invalid_f4', '0712345678', 'a@example.ac.tz');
    }

    public function testRequestConfirmationCodeWithEmptyF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->requestConfirmationCode('', '0712345678', 'a@example.ac.tz');
    }

    public function testRequestConfirmationCodeRequiresAMobileNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('MobileNumber');

        $this->resource->requestConfirmationCode(self::F4_INDEX, '', 'a@example.ac.tz');
    }

    public function testRequestConfirmationCodeRequiresAnEmailAddress(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('EmailAddress');

        $this->resource->requestConfirmationCode(self::F4_INDEX, '0712345678', '');
    }

    /* --------------------------------------------------------------- 3.13 */

    public function testRejectAdmissionWithValidData(): void
    {
        $this->http->addResponse(
            '/admission/reject',
            '<Response><ResponseParameters><f4indexno>'.self::F4_INDEX.'</f4indexno>'
            .'<StatusCode>200</StatusCode><StatusDescription>SUCCESSFUL</StatusDescription>'
            .'</ResponseParameters></Response>'
        );

        $result = $this->resource->reject(self::F4_INDEX, 'Applicant withdrew');

        $this->assertStringEndsWith('/admission/reject', (string) $this->http->requests[0]['url']);
        $this->assertSame('200', (string) $result['ResponseParameters']['StatusCode']);
    }

    /**
     * Spec 3.13 defines a single field. A reason may be supplied for the
     * caller's own audit trail but must never reach TCU.
     */
    public function testRejectAdmissionDoesNotTransmitTheReason(): void
    {
        $this->resource->reject(self::F4_INDEX, 'Applicant withdrew');

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<f4indexno>'.self::F4_INDEX.'</f4indexno>', $body);
        $this->assertStringNotContainsString('Applicant withdrew', $body);
        $this->assertStringNotContainsString('<reason>', $body);
    }

    public function testRejectAdmissionAcceptsNoReasonAtAll(): void
    {
        $this->resource->reject(self::F4_INDEX);

        $this->assertSame(1, substr_count((string) $this->http->requests[0]['body'], '<RequestParameters>'));
    }

    public function testRejectAdmissionWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->reject('invalid_f4', 'Applicant withdrew');
    }

    public function testRejectAdmissionSendsNothingWhenValidationFails(): void
    {
        try {
            $this->resource->reject('invalid_f4');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('F4 Index Number', $e->getMessage());
        }

        $this->assertSame([], $this->http->requests);
    }
}
