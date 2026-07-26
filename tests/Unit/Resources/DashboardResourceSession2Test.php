<?php

declare(strict_types=1);

/**
 * TCU API Client - Dashboard Resource Session 2 Unit Tests
 *
 * Unit tests for spec 3.7 (Populate Dashboard) on DashboardResource.
 *
 * The previous revision used programme codes like 'PROG001' that the endpoint
 * correctly rejects — 3.7 takes a Varchar(5) guidebook code such as DM023 —
 * and passed a fourth $additionalData argument that populate() does not accept
 * and TCU does not define. 3.7 carries exactly three fields: ProgrammeCode,
 * Males and Females.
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

class DashboardResourceSession2Test extends TestCase
{
    private DashboardResource $resource;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
        $this->resource = $client->dashboard();

        $this->http->addResponse(
            '/dashboard/populate',
            '<Response><ResponseParameters><StatusCode>200</StatusCode>'
            .'<StatusDescription>Operation was performed successfully</StatusDescription>'
            .'</ResponseParameters></Response>'
        );
    }

    public function testPopulateDashboardWithValidData(): void
    {
        $response = $this->resource->populate('DM023', 120, 95);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringEndsWith('/dashboard/populate', (string) $this->http->requests[0]['url']);
        $this->assertStringContainsString('<ProgrammeCode>DM023</ProgrammeCode>', $body);
        $this->assertStringContainsString('<Males>120</Males>', $body);
        $this->assertStringContainsString('<Females>95</Females>', $body);
        $this->assertSame(200, (int) $response->getStatusCode());
    }

    /**
     * Zero is a legitimate count — a programme may have attracted no applicants
     * of one sex — and must still be transmitted.
     */
    public function testPopulateDashboardWithZeroCounts(): void
    {
        $this->resource->populate('DM023', 0, 0);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<Males>0</Males>', $body);
        $this->assertStringContainsString('<Females>0</Females>', $body);
    }

    public function testPopulateDashboardWithLargeNumbers(): void
    {
        $this->resource->populate('UD038', 9999, 8888);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<Males>9999</Males>', $body);
        $this->assertStringContainsString('<Females>8888</Females>', $body);
    }

    public function testPopulateDashboardSendsOnlyTheThreeSpecFields(): void
    {
        $this->resource->populate('DM023', 10, 20);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertSame(1, substr_count($body, '<RequestParameters>'));
        $this->assertStringNotContainsString('<operation>', $body);
        $this->assertStringNotContainsString('academic_year', $body);
    }

    public function testPopulateDashboardWithInvalidProgrammeCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid programme code format');

        $this->resource->populate('invalid_programme', 10, 20);
    }

    public function testPopulateDashboardWithNegativeMaleCount(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Male count must be non-negative');

        $this->resource->populate('DM023', -5, 20);
    }

    public function testPopulateDashboardWithNegativeFemaleCount(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Female count must be non-negative');

        $this->resource->populate('DM023', 10, -15);
    }

    public function testPopulateDashboardSendsNothingWhenValidationFails(): void
    {
        try {
            $this->resource->populate('DM023', -5, -10);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('non-negative', $e->getMessage());
        }

        $this->assertSame([], $this->http->requests);
    }

    public function testPopulateDashboardResponseStructure(): void
    {
        $response = $this->resource->populate('DM023', 120, 95);

        $this->assertSame(120, $response->getMaleCount());
        $this->assertSame(95, $response->getFemaleCount());
        $this->assertSame(215, $response->getTotalCount());
        $this->assertSame(200, $response->getStatusCode());
    }
}
