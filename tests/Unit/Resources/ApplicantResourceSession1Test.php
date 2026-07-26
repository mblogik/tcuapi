<?php

declare(strict_types=1);

/**
 * TCU API Client - Applicant Resource Session 1 Unit Tests
 *
 * Unit tests for spec 3.1 (check status), 3.2 (add applicant) and 3.3 (submit
 * programme choices) on ApplicantResource.
 *
 * The previous revision of this file called a multi-argument API that does not
 * exist — checkStatus($f4, $f6, $avn), add($f4, $data) and
 * submitProgrammeChoices($f4, $programmes, $contactDetails) — and expected an
 * <operation> element in the payload that appears nowhere in the
 * specification. The real methods take a single applicant record, or a list of
 * them, because TCU's payloads are flat field maps with one
 * <RequestParameters> block per applicant. Those tests are replaced with the
 * real contract.
 *
 * @package    MBLogik\TCUAPIClient\Tests\Unit\Resources
 * @license    MIT
 */

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\ApplicantResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

class ApplicantResourceSession1Test extends TestCase
{
    private ApplicantResource $resource;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
        $this->resource = $client->applicants();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function applicant(array $overrides = []): array
    {
        return array_merge([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
        ], $overrides);
    }

    /* ---------------------------------------------------------------- 3.1 */

    public function testCheckStatusWithValidF4IndexNumber(): void
    {
        $this->http->addResponse(
            '/applicants/checkStatus',
            '<Response><ResponseParameters><f4indexno>S0123/0001/2023</f4indexno>'
            .'<StatusCode>202</StatusCode><StatusDescription>CLEAR</StatusDescription>'
            .'</ResponseParameters></Response>'
        );

        $response = $this->resource->checkStatus('S0123/0001/2023');

        $this->assertStringEndsWith('/applicants/checkStatus', (string) $this->http->requests[0]['url']);
        $this->assertSame('202', (string) $response->getStatusCode());
    }

    public function testCheckStatusWithMultipleIndexNumbers(): void
    {
        $responses = $this->resource->checkStatus(['S0123/0001/2023', 'S0124/0002/2023']);

        $this->assertIsArray($responses);
        $this->assertCount(2, $responses);
    }

    public function testCheckStatusWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 Index Number format');

        $this->resource->checkStatus('invalid_f4');
    }

    public function testCheckStatusReportsThePositionOfEachInvalidIndexNumber(): void
    {
        try {
            $this->resource->checkStatus(['S0123/0001/2023', 'invalid_f4']);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('position 1', implode(' ', $e->getErrors()));
        }

        $this->assertSame([], $this->http->requests);
    }

    public function testCheckStatusRejectsANonStringNonArrayArgument(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->checkStatus(null);
    }

    /* ---------------------------------------------------------------- 3.2 */

    public function testAddApplicantWithValidData(): void
    {
        $this->resource->add($this->applicant());

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringEndsWith('/applicants/add', (string) $this->http->requests[0]['url']);
        $this->assertStringContainsString('<f4indexno>S0123/0001/2023</f4indexno>', $body);
        $this->assertStringContainsString('<f6indexno>S0123/0001/2025</f6indexno>', $body);
        $this->assertStringContainsString('<Gender>M</Gender>', $body);
        $this->assertStringContainsString('<Category>A</Category>', $body);
        $this->assertStringNotContainsString('<operation>', $body);
    }

    public function testAddApplicantCarriesTheOptionalOtherIndexNumbers(): void
    {
        $this->resource->add($this->applicant([
            'Otherf4indexno' => 'S0123/0009/2020',
            'Otherf6indexno' => 'S0123/0009/2022',
        ]));

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<Otherf4indexno>S0123/0009/2020</Otherf4indexno>', $body);
        $this->assertStringContainsString('<Otherf6indexno>S0123/0009/2022</Otherf6indexno>', $body);
    }

    public function testAddApplicantWithMissingRequiredFields(): void
    {
        try {
            $this->resource->add(['f4indexno' => 'S0123/0001/2023']);
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $errors = implode(' ', $e->getErrors());

            $this->assertStringContainsString('f6indexno', $errors);
            $this->assertStringContainsString('Gender', $errors);
            $this->assertStringContainsString('Category', $errors);
        }

        $this->assertSame([], $this->http->requests);
    }

    public function testAddApplicantWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 index number format');

        $this->resource->add($this->applicant(['f4indexno' => 'S0123456789']));
    }

    public function testAddApplicantWithInvalidGender(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Must be 'M' or 'F'");

        $this->resource->add($this->applicant(['Gender' => 'X']));
    }

    public function testAddApplicantWithInvalidCategory(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid Category');

        $this->resource->add($this->applicant(['Category' => 'Z']));
    }

    public function testAddApplicantAcceptsAListOfApplicants(): void
    {
        $this->resource->add([
            $this->applicant(),
            $this->applicant(['f4indexno' => 'S0124/0002/2023', 'Gender' => 'F']),
        ]);

        $this->assertSame(2, substr_count((string) $this->http->requests[0]['body'], '<RequestParameters>'));
    }

    public function testAddApplicantRejectsANonArrayArgument(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Applicant data must be an array');

        $this->resource->add('S0123/0001/2023');
    }

    /* ---------------------------------------------------------------- 3.3 */

    public function testSubmitProgrammeChoicesWithValidData(): void
    {
        $this->resource->submitProgrammeChoices($this->applicant([
            'SelectedProgrammes' => 'DM023,DM024',
        ]));

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringEndsWith('/applicants/submitProgramme', (string) $this->http->requests[0]['url']);
        $this->assertStringContainsString('<SelectedProgrammes>DM023,DM024</SelectedProgrammes>', $body);
    }

    public function testSubmitProgrammeChoicesWithInvalidF4IndexNumber(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid F4 index number format');

        $this->resource->submitProgrammeChoices($this->applicant([
            'f4indexno' => 'S0123456789',
            'SelectedProgrammes' => 'DM023',
        ]));
    }

    public function testSubmitProgrammeChoicesWithInvalidProgrammeCode(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invalid programme code format');

        $this->resource->submitProgrammeChoices($this->applicant([
            'SelectedProgrammes' => 'DM023,not-a-code',
        ]));
    }

    public function testSubmitProgrammeChoicesRequiresSelectedProgrammes(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('SelectedProgrammes');

        $this->resource->submitProgrammeChoices($this->applicant());
    }

    public function testSubmitProgrammeChoicesRejectsANonArrayArgument(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Applicant data must be an array');

        $this->resource->submitProgrammeChoices('S0123/0001/2023');
    }
}
