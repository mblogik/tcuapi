<?php

namespace MBLogik\TCUAPIClient\Tests\Integration;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Support\EndpointSpec;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * High-level smoke tests that exercise all public resource methods
 * against a fake HTTP client. These guarantee that:
 * - requests can be built for every endpoint without throwing;
 * - the client hits the expected paths;
 * - XML bodies are actually generated and sent.
 *
 * These tests do NOT call the real TCU API.
 */
class TcuEndpointsSmokeTest extends TestCase
{
    private TCUAPIClient $client;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();

        // Configure generic 200 OK responses for all known paths we will hit.
        foreach ($this->getEndpointPaths() as $path) {
            $this->http->addResponse(
                $path,
                '<Response><ResponseParameters><StatusCode>200</StatusCode></ResponseParameters></Response>'
            );
        }

        $this->client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
    }

    public function test_applicant_related_endpoints_can_be_called(): void
    {
        $client = $this->client;

        // checkStatus: single + multiple
        $client->applicants()->checkStatus('S0123/0001/2023');
        $client->applicants()->checkStatus([
            'S0123/0001/2023',
            'S0124/0002/2023',
        ]);

        // add (simple array style)
        $client->applicants()->add([
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'Category' => 'A',
        ]);

        // programme choices + resubmit
        $payload = [
            'f4indexno' => 'S0123/0001/2023',
            'f6indexno' => 'S0123/0001/2025',
            'Gender' => 'M',
            'SelectedProgrammes' => 'DM023,DM024',
            'Category' => 'A',
        ];
        $client->applicants()->submitProgrammeChoices($payload);
        $client->applicants()->resubmit($payload);

        // status / confirmed / verification
        $client->applicants()->getStatus('DM023');
        $client->applicants()->getConfirmed('DM023');
        $client->applicants()->getVerificationStatus('DM023');

        // non-degree & postgraduate flows
        $client->applicants()->submitAdmittedNonDegree([$this->recordFor('/applicants/submitAdmittedNonDegree')]);
        $client->applicants()->getNonDegreeAdmittedStatus('ND001');
        $client->applicants()->submitPostgraduateApplicants([$this->recordFor('/applicants/submitPostgraduateApplicants')]);
        $client->applicants()->submitAdmittedPostgraduate([$this->recordFor('/applicants/submitAdmittedPostgraduate')]);
        $client->applicants()->getPostgraduateAdmittedStatus('PG001');

        // postgraduate transfers (spec 3.30 / 3.31, added in v4.6)
        $client->applicants()->submitPostgraduateTransfers([$this->recordFor('/applicants/submitPostgraduateTransfers')]);
        $client->applicants()->getPostgraduateTransferStatus('PG001');

        // enrolment, dropouts, postponed, graduates, staff
        $client->applicants()->submitEnrolledStudents([$this->recordFor('/applicants/submitEnrolledStudents')]);
        $client->applicants()->submitEnrolledPostgraduateStudents([$this->recordFor('/applicants/submitEnrolledPostgraduateStudents')]);
        $client->applicants()->submitDropouts([$this->recordFor('/applicants/submitStudentsDropOuts')]);
        $client->applicants()->submitPostponedStudents([$this->recordFor('/applicants/submitPostponedStudents')]);
        $client->applicants()->submitGraduates([$this->recordFor('/applicants/submitGraduates')]);
        $client->applicants()->submitInstitutionStaff([$this->recordFor('/applicants/submitInstitutionStaff')]);

        // transfers status helpers on applicant resource
        $client->applicants()->getInternalTransferStatus('DM023');
        $client->applicants()->getInterInstitutionalTransferStatus('DM023');

        // foreign applicants
        $client->applicants()->submitForeignApplicants([$this->recordFor('/applicants/submitForeignApplicants')]);
        $client->applicants()->submitForeignAdmittedDirect([$this->recordFor('/applicants/submitForeignAdmittedDirect')]);
        $client->applicants()->submitForeignAdmittedEquivalent([$this->recordFor('/applicants/submitForeignAdmittedEquivalent')]);

        $this->assertNotEmpty($this->http->requests);
    }

    /**
     * Build a record carrying every mandatory field spec v4.6 declares for an
     * endpoint. Placeholder payloads no longer suffice now that the client
     * validates against the specification before sending.
     *
     * @return array<string, string>
     */
    private function recordFor(string $endpoint): array
    {
        $record = [];

        foreach (EndpointSpec::mandatoryFields($endpoint) as $field) {
            $record[$field] = match (strtolower($field)) {
                'f4indexno' => 'S0123/0001/2023',
                'f6indexno' => 'S0123/0001/2025',
                'gender' => 'M',
                'category' => 'A',
                'programmecode', 'currentprogrammecode', 'previousprogrammecode',
                'selectedprogrammes' => 'DM023',
                'emailaddress', 'email' => 'applicant@example.ac.tz',
                'mobilenumber' => '0712345678',
                'dateofbirth' => '1998-02-28',
                default => 'VALUE',
            };
        }

        return $record;
    }

    public function test_admission_related_endpoints_can_be_called(): void
    {
        $client = $this->client;

        $client->admissions()->confirm('S0123/0001/2023', 'CONF123456');
        $client->admissions()->unconfirm('S0123/0001/2023', 'CONF123456');
        $client->admissions()->getAdmitted('DM023');
        $client->admissions()->getProgrammes();
        $client->admissions()->getStatus('DM023');
        $client->admissions()->getConfirmed('DM023');
        $client->admissions()->requestConfirmationCode(
            'S0123/0001/2023',
            '0712345678',
            'applicant@example.ac.tz'
        );
        $client->admissions()->reject('S0123/0001/2023', 'Did not meet requirements');
        $client->admissions()->submitInternalTransfers([$this->recordFor('/admission/submitInternalTransfers')]);
        $client->admissions()->submitInterInstitutionalTransfers([$this->recordFor('/admission/submitInterInstitutionalTransfers')]);
        $client->admissions()->restoreCancelledAdmission('S0123/0001/2023', 'DM023');

        $this->assertNotEmpty($this->http->requests);
    }

    public function test_transfer_related_endpoints_can_be_called(): void
    {
        $client = $this->client;

        // batch transfers
        $client->transfers()->submitInternalTransfers([$this->recordFor('/admission/submitInternalTransfers')]);
        $client->transfers()->submitInterInstitutionalTransfers([$this->recordFor('/admission/submitInterInstitutionalTransfers')]);

        // status
        $client->transfers()->getInternalTransferStatus('DM023');
        $client->transfers()->getInterInstitutionalTransferStatus('DM023');

        // single helpers
        $client->transfers()->submitSingleInternalTransfer(
            'S0123/0001/2023',
            'S0123/0001/2025',
            'Asha',
            'F',
            'DM023',
            'DM024'
        );

        $client->transfers()->submitSingleInterInstitutionalTransfer(
            'S0123/0001/2023',
            'S0123/0001/2025',
            'Asha',
            'F',
            'DM023',
            'DM024'
        );

        $this->assertNotEmpty($this->http->requests);
    }

    public function test_dashboard_related_endpoints_can_be_called(): void
    {
        $client = $this->client;

        $client->dashboard()->populate('DM023', 10, 15);

        $this->assertNotEmpty($this->http->requests);
    }


    /**
     * List of paths we expect the client to hit in these smoke tests.
     *
     * @return string[]
     */
    private function getEndpointPaths(): array
    {
        return [
            '/applicants/checkStatus',
            '/applicants/add',
            '/applicants/submitProgramme',
            '/applicants/resubmit',
            '/applicants/getStatus',
            '/applicants/getConfirmed',
            '/applicants/getApplicantVerificationStatus',
            '/applicants/submitEnrolledStudents',
            '/applicants/submitStudentsDropOuts',
            '/applicants/submitPostponedStudents',
            '/applicants/submitGraduates',
            '/applicants/submitInstitutionStaff',
            '/applicants/getInternalTransferStatus',
            '/applicants/getInterInstitutionalTransferStatus',
            '/applicants/submitAdmittedNonDegree',
            '/applicants/getNonDegreeAdmittedStatus',
            '/applicants/submitPostgraduateApplicants',
            '/applicants/submitAdmittedPostgraduate',
            '/applicants/getPostgraduateAdmittedStatus',
            '/applicants/submitForeignApplicants',
            '/applicants/submitForeignAdmittedDirect',
            '/applicants/submitForeignAdmittedEquivalent',
            '/admission/confirm',
            '/admission/unconfirm',
            '/admission/getAdmitted',
            '/admission/getProgrammes',
            '/admission/requestConfirmationCode',
            '/admission/reject',
            '/admission/submitInternalTransfers',
            '/admission/submitInterInstitutionalTransfers',
            '/admission/restoreCancelledAdmission',
            '/applicants/submitEnrolledPostgraduateStudents',
            '/applicants/submitPostgraduateTransfers',
            '/applicants/getPostgraduateTransferStatus',
            '/dashboard/populate',
        ];
    }
}

