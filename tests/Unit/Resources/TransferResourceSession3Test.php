<?php

declare(strict_types=1);

/**
 * TCU API Client - Transfer Resource Session 3 Unit Tests
 *
 * Unit tests for spec 3.14 / 3.15 (submit transfers) and 3.20 / 3.21 (read the
 * verification verdict back) on TransferResource.
 *
 * The previous revision of this file tested a fabricated contract: snake_case
 * `from_programme_code` / `to_programme_code` / `from_institution_code` fields,
 * a free-text `reason`, and cancelTransfer() / getTransferHistory() methods.
 * None of those exist in spec v4.6 — TCU names the programmes by direction
 * (CurrentProgrammeCode / PreviousProgrammeCode), carries no institution codes
 * (it knows the caller from the UsernameToken), and offers no cancellation or
 * history endpoint. Those tests are replaced with the real contract.
 *
 * @package    MBLogik\TCUAPIClient\Tests\Unit\Resources
 * @license    MIT
 */

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\TransferResource;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

class TransferResourceSession3Test extends TestCase
{
    private TransferResource $resource;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
        $this->resource = $client->transfers();
    }

    /**
     * @return array<string, string>
     */
    private function transferRecord(array $overrides = []): array
    {
        return array_merge([
            'FirstName' => 'Asha',
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'F',
            'CurrentProgrammeCode' => 'DM024',
            'PreviousProgrammeCode' => 'DM023',
        ], $overrides);
    }

    public function test_submit_internal_transfers_posts_to_the_spec_path(): void
    {
        $this->resource->submitInternalTransfers([$this->transferRecord()]);

        $request = $this->http->requests[0];

        $this->assertStringEndsWith('/admission/submitInternalTransfers', (string) $request['url']);
        $this->assertStringContainsString('<CurrentProgrammeCode>DM024</CurrentProgrammeCode>', (string) $request['body']);
        $this->assertStringContainsString('<PreviousProgrammeCode>DM023</PreviousProgrammeCode>', (string) $request['body']);
    }

    public function test_submit_inter_institutional_transfers_posts_to_the_spec_path(): void
    {
        $this->resource->submitInterInstitutionalTransfers([$this->transferRecord()]);

        $this->assertStringEndsWith(
            '/admission/submitInterInstitutionalTransfers',
            (string) $this->http->requests[0]['url']
        );
    }

    public function test_each_transfer_record_becomes_its_own_request_parameters_block(): void
    {
        $this->resource->submitInternalTransfers([
            $this->transferRecord(),
            $this->transferRecord(['f4indexno' => 'S0124/0002/2023']),
        ]);

        $this->assertSame(2, substr_count((string) $this->http->requests[0]['body'], '<RequestParameters>'));
    }

    public function test_submit_internal_transfers_rejects_an_empty_list(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->submitInternalTransfers([]);
    }

    public function test_submit_internal_transfers_reports_missing_mandatory_fields(): void
    {
        try {
            $this->resource->submitInternalTransfers([
                ['f4indexno' => 'S0123/0001/2023'],
            ]);
            $this->fail('Expected a ValidationException for the missing mandatory fields.');
        } catch (ValidationException $e) {
            $errors = implode(' ', $e->getErrors());

            $this->assertStringContainsString('CurrentProgrammeCode', $errors);
            $this->assertStringContainsString('PreviousProgrammeCode', $errors);
            $this->assertStringContainsString('FirstName', $errors);
        }

        $this->assertSame([], $this->http->requests);
    }

    public function test_submit_single_internal_transfer_builds_one_spec_shaped_record(): void
    {
        $this->resource->submitSingleInternalTransfer(
            'S0123/0001/2023',
            'S0123/0001/2025',
            'Asha',
            'F',
            'DM023',
            'DM024'
        );

        $body = (string) $this->http->requests[0]['body'];

        $this->assertSame(1, substr_count($body, '<RequestParameters>'));
        $this->assertStringContainsString('<FirstName>Asha</FirstName>', $body);
        $this->assertStringContainsString('<CurrentProgrammeCode>DM024</CurrentProgrammeCode>', $body);
        $this->assertStringContainsString('<PreviousProgrammeCode>DM023</PreviousProgrammeCode>', $body);

        // TCU defines no institution codes or reason on 3.14.
        $this->assertStringNotContainsString('institution', strtolower($body));
        $this->assertStringNotContainsString('<reason>', $body);
    }

    public function test_submit_single_inter_institutional_transfer_builds_one_spec_shaped_record(): void
    {
        $this->resource->submitSingleInterInstitutionalTransfer(
            'S0123/0001/2023',
            'S0123/0001/2025',
            'Asha',
            'F',
            'DM023',
            'DM024'
        );

        $this->assertStringEndsWith(
            '/admission/submitInterInstitutionalTransfers',
            (string) $this->http->requests[0]['url']
        );
    }

    public function test_single_transfer_rejects_a_malformed_index_number(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->submitSingleInternalTransfer(
            'invalid_f4',
            'S0123/0001/2025',
            'Asha',
            'F',
            'DM023',
            'DM024'
        );
    }

    public function test_single_transfer_rejects_identical_programmes(): void
    {
        try {
            $this->resource->submitSingleInternalTransfer(
                'S0123/0001/2023',
                'S0123/0001/2025',
                'Asha',
                'F',
                'DM023',
                'DM023'
            );
            $this->fail('Expected a ValidationException for identical programmes.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString(
                'Previous and current programmes cannot be the same',
                implode(' ', $e->getErrors())
            );
        }
    }

    /**
     * 3.20 / 3.21 live under /applicants/, not the /transfers/ prefix earlier
     * revisions used — that prefix does not exist at api.tcu.go.tz.
     */
    public function test_get_internal_transfer_status_uses_the_applicants_path(): void
    {
        $this->resource->getInternalTransferStatus('DM023');

        $request = $this->http->requests[0];

        $this->assertStringEndsWith('/applicants/getInternalTransferStatus', (string) $request['url']);
        $this->assertStringContainsString('<ProgrammeCode>DM023</ProgrammeCode>', (string) $request['body']);
        $this->assertStringNotContainsString('<programme_code>', (string) $request['body']);
    }

    public function test_get_inter_institutional_transfer_status_uses_the_applicants_path(): void
    {
        $this->resource->getInterInstitutionalTransferStatus('DM023');

        $this->assertStringEndsWith(
            '/applicants/getInterInstitutionalTransferStatus',
            (string) $this->http->requests[0]['url']
        );
    }

    public function test_transfer_status_rejects_a_malformed_programme_code(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->getInternalTransferStatus('!!invalid!!');
    }
}
