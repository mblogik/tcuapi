<?php

declare(strict_types=1);

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\ApplicantResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * Unit coverage for ApplicantResource's actual public API.
 *
 * The previous revision of this file tested an imagined CRUD surface —
 * get(), getAll(), update(), delete(), checkStatusMultiple(), getClient(),
 * getName(), getBaseEndpoint() — none of which exist on the class, and none of
 * which TCU publishes an endpoint for: spec v4.6 offers no applicant read,
 * list, update or delete operation. Those 31 tests could never have passed.
 * They are replaced here with tests of what the class really does.
 */
class ApplicantResourceTest extends TestCase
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

    public function test_check_status_accepts_a_single_index_number(): void
    {
        $this->http->addResponse(
            '/applicants/checkStatus',
            '<Response><ResponseParameters><f4indexno>S0123/0001/2023</f4indexno>'
            .'<StatusCode>202</StatusCode><StatusDescription>CLEAR</StatusDescription>'
            .'</ResponseParameters></Response>'
        );

        $this->resource->checkStatus('S0123/0001/2023');

        $this->assertNotEmpty($this->http->requests);
        $this->assertStringContainsString(
            '<f4indexno>S0123/0001/2023</f4indexno>',
            (string) $this->http->requests[0]['body']
        );
    }

    public function test_check_status_accepts_many_index_numbers(): void
    {
        $this->resource->checkStatus(['S0123/0001/2023', 'S0124/0002/2023']);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<f4indexno>S0123/0001/2023</f4indexno>', $body);
        $this->assertStringContainsString('<f4indexno>S0124/0002/2023</f4indexno>', $body);
    }

    public function test_check_status_rejects_a_malformed_index_number(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->checkStatus('NOT-AN-INDEX');
    }

    public function test_check_status_rejects_a_non_string_non_array_argument(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->checkStatus(123);
    }

    public function test_add_accepts_a_single_applicant_record(): void
    {
        $this->resource->add([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
        ]);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertSame(1, substr_count($body, '<RequestParameters>'));
        $this->assertStringContainsString('<Category>A</Category>', $body);
    }

    public function test_add_accepts_a_list_of_applicants(): void
    {
        $this->resource->add([
            [
                'f4indexno' => 'S0123/0001/2023',
                'f6indexno' => 'S0123/0001/2025',
                'Gender' => 'M',
                'Category' => 'A',
            ],
            [
                'f4indexno' => 'S0124/0002/2023',
                'f6indexno' => 'S0124/0002/2025',
                'Gender' => 'F',
                'Category' => 'D',
            ],
        ]);

        $this->assertSame(2, substr_count((string) $this->http->requests[0]['body'], '<RequestParameters>'));
    }

    /**
     * A single record missing f4indexno must be reported as a missing field,
     * not silently walked as if it were a list of applicants.
     */
    public function test_add_reports_a_missing_index_number_on_a_single_record(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->add([
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
        ]);
    }

    public function test_add_rejects_an_invalid_gender(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->add([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'X',
            'Category' => 'A',
        ]);
    }

    public function test_add_rejects_an_invalid_category(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->add([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'Z',
        ]);
    }

    public function test_submit_selected_applicant_requires_a_programme_admitted(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->submitSelectedApplicant([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
            'SelectedProgrammes' => 'DM023',
        ]);
    }

    /**
     * TCU distinguishes a not-selected applicant by an EMPTY ProgrammeAdmitted.
     */
    public function test_submit_not_selected_applicant_sends_an_empty_programme_admitted(): void
    {
        $this->resource->submitNotSelectedApplicant([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
            'ProgrammeAdmitted' => 'DM023',
        ]);

        $body = (string) $this->http->requests[0]['body'];

        $this->assertStringContainsString('<ProgrammeAdmitted></ProgrammeAdmitted>', $body);
        $this->assertStringContainsString('NOT-PROVIDED', $body);
    }

    public function test_category_is_derived_from_the_certificate_type(): void
    {
        $this->assertSame('A', ApplicantResource::categoryForCertType('acsee'));
        $this->assertSame('A', ApplicantResource::categoryForCertType('ACSEE-Equiv'));
        $this->assertSame('B', ApplicantResource::categoryForCertType('bachelor'));
        $this->assertSame('R', ApplicantResource::categoryForCertType('rpl'));
        $this->assertSame('F', ApplicantResource::categoryForCertType('open'));
        $this->assertSame('D', ApplicantResource::categoryForCertType('avn'));
        $this->assertSame('D', ApplicantResource::categoryForCertType('something-unknown'));
    }

    public function test_resubmit_applicant_details_delegates_to_resubmit(): void
    {
        $this->resource->resubmitApplicantDetails([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
            'SelectedProgrammes' => 'DM023',
        ]);

        $this->assertStringEndsWith('/applicants/resubmit', (string) $this->http->requests[0]['url']);
    }

    public function test_download_helpers_reject_a_malformed_programme_code(): void
    {
        $methods = ['getStatus', 'getConfirmed', 'getVerificationStatus', 'getPostgraduateTransferStatus'];

        foreach ($methods as $method) {
            try {
                $this->resource->{$method}('!!invalid!!');
                $this->fail("Expected {$method}() to reject a malformed programme code.");
            } catch (ValidationException $e) {
                $this->assertStringContainsString('programme code', strtolower($e->getMessage()));
            }
        }

        $this->assertSame([], $this->http->requests, 'No request should have been sent.');
    }

    /**
     * Programme codes are whatever TCU published for the institution in its
     * Guide Book. The spec states a column width and nothing else — no shape —
     * so the client must not impose one.
     *
     * Earlier revisions enforced `^[A-Z]{2}[0-9]{3}$` (exactly two letters then
     * three digits) in three separate resources, plus `{3,10}` and `{4,10}`
     * length caps elsewhere. Real codes like UDZ001 and PMS0012 failed those
     * rules and were rejected locally, so the submission never reached TCU.
     *
     */
    #[\PHPUnit\Framework\Attributes\DataProvider("realWorldProgrammeCodes")]
    public function test_it_accepts_the_programme_code_shapes_institutions_actually_use(string $code): void
    {
        $this->resource->getStatus($code);

        $this->assertStringContainsString(
            "<ProgrammeCode>{$code}</ProgrammeCode>",
            (string) $this->http->requests[0]['body']
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function realWorldProgrammeCodes(): array
    {
        return [
            'two letters, three digits' => ['UD001'],
            'three letters, three digits' => ['UDZ001'],
            'three letters, four digits' => ['PMS0012'],
            'longer than any spec column width' => ['BSCCS2024'],
            'lowercase' => ['udz001'],
            'short' => ['A1'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider("malformedProgrammeCodes")]
    public function test_it_still_rejects_a_non_alphanumeric_programme_code(string $code): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->getStatus($code);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function malformedProgrammeCodes(): array
    {
        return [
            'empty' => [''],
            'embedded space' => ['UD 01'],
            'punctuation' => ['PM-01'],
            'markup' => ['!!invalid!!'],
        ];
    }
}
