<?php

declare(strict_types=1);

namespace MBLogik\TCUAPIClient\Tests\Integration;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Support\EndpointSpec;
use MBLogik\TCUAPIClient\Tests\Support\FakeHttpClient;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * Conformance tests against "API Specification Documentation for Integrated
 * Admission System v4.6 (July 2026)".
 *
 * These assert the shape of the XML that actually leaves the client, not just
 * that a method can be called without throwing.
 */
class SpecConformanceTest extends TestCase
{
    private TCUAPIClient $client;

    private FakeHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->http = new FakeHttpClient();
        $this->client = new TCUAPIClient($this->getTestConfiguration(), $this->http);
    }

    /**
     * A bulk submission must produce one <RequestParameters> block per record,
     * all inside a single <Request>. Wrapping the records in a collection
     * element instead used to blow up with a TypeError out of htmlspecialchars().
     */
    public function test_bulk_submission_emits_one_request_parameters_block_per_record(): void
    {
        $records = [
            $this->minimalRecordFor('/applicants/submitGraduates', ['F4indexno' => 'S0100/0001/2020']),
            $this->minimalRecordFor('/applicants/submitGraduates', ['F4indexno' => 'S0100/0002/2020']),
            $this->minimalRecordFor('/applicants/submitGraduates', ['F4indexno' => 'S0100/0003/2020']),
        ];

        $this->client->applicants()->submitGraduates($records);

        $body = $this->lastRequestBody();

        $this->assertSame(3, substr_count($body, '<RequestParameters>'));
        $this->assertSame(1, substr_count($body, '<Request>'));
        $this->assertStringContainsString('<F4indexno>S0100/0002/2020</F4indexno>', $body);

        // The collection wrapper names used by the previous implementation must
        // not appear as elements.
        $this->assertStringNotContainsString('<graduates>', $body);
        $this->assertStringNotContainsString('<students>', $body);
    }

    public function test_single_record_endpoint_emits_exactly_one_block(): void
    {
        $this->client->applicants()->getStatus('DM023');

        $body = $this->lastRequestBody();

        $this->assertSame(1, substr_count($body, '<RequestParameters>'));
        $this->assertStringContainsString('<ProgrammeCode>DM023</ProgrammeCode>', $body);
    }

    /**
     * The download endpoints take <ProgrammeCode>, not <programme_code>, and
     * carry no invented <operation> element.
     */
    public function test_download_endpoints_use_spec_field_names(): void
    {
        $applicants = $this->client->applicants();

        $applicants->getStatus('DM023');
        $applicants->getConfirmed('DM023');
        $applicants->getVerificationStatus('DM023');
        $applicants->getNonDegreeAdmittedStatus('DM023');
        $applicants->getPostgraduateAdmittedStatus('DM023');
        $applicants->getInternalTransferStatus('DM023');
        $applicants->getInterInstitutionalTransferStatus('DM023');
        $applicants->getPostgraduateTransferStatus('DM023');

        $this->assertCount(8, $this->http->requests);

        foreach ($this->http->requests as $request) {
            $this->assertStringContainsString('<ProgrammeCode>DM023</ProgrammeCode>', (string) $request['body']);
            $this->assertStringNotContainsString('<programme_code>', (string) $request['body']);
            $this->assertStringNotContainsString('<operation>', (string) $request['body']);
        }
    }

    /**
     * 3.9 has no request payload at all beyond the auth header.
     */
    public function test_get_programmes_sends_no_invented_parameters(): void
    {
        $this->client->admissions()->getProgrammes();

        $this->assertStringNotContainsString('<operation>', $this->lastRequestBody());
    }

    /**
     * Spec 3.30 — added in v4.6.
     */
    public function test_submit_postgraduate_transfers_hits_the_spec_path(): void
    {
        $this->client->applicants()->submitPostgraduateTransfers([
            $this->minimalRecordFor('/applicants/submitPostgraduateTransfers', [
                'CurrentProgrammeCode' => 'PM101',
                'PreviousProgrammeCode' => 'PM100',
            ]),
        ]);

        $request = $this->http->requests[0];

        $this->assertStringEndsWith('/applicants/submitPostgraduateTransfers', (string) $request['url']);
        $this->assertStringContainsString('<CurrentProgrammeCode>PM101</CurrentProgrammeCode>', (string) $request['body']);
    }

    /**
     * Spec 3.31 — added in v4.6.
     */
    public function test_get_postgraduate_transfer_status_hits_the_spec_path(): void
    {
        $this->client->applicants()->getPostgraduateTransferStatus('PM101');

        $this->assertStringEndsWith(
            '/applicants/getPostgraduateTransferStatus',
            (string) $this->http->requests[0]['url']
        );
    }

    /**
     * 3.12 delivers the code by SMS *and* email, so both contact fields are
     * mandatory; the older single-argument form could never have worked.
     */
    public function test_request_confirmation_code_sends_all_three_mandatory_fields(): void
    {
        $this->client->admissions()->requestConfirmationCode(
            'S0123/0001/2023',
            '0712345678',
            'applicant@example.ac.tz'
        );

        $body = $this->lastRequestBody();

        $this->assertStringContainsString('<f4indexno>S0123/0001/2023</f4indexno>', $body);
        $this->assertStringContainsString('<MobileNumber>0712345678</MobileNumber>', $body);
        $this->assertStringContainsString('<EmailAddress>applicant@example.ac.tz</EmailAddress>', $body);
    }

    /**
     * 3.22 is keyed on the programme the admission is restored into, not on a
     * free-text reason.
     */
    public function test_restore_cancelled_admission_sends_programme_code(): void
    {
        $this->client->admissions()->restoreCancelledAdmission('S0123/0001/2023', 'DM023');

        $body = $this->lastRequestBody();

        $this->assertStringContainsString('<ProgrammeCode>DM023</ProgrammeCode>', $body);
        $this->assertStringNotContainsString('<reason>', $body);
    }

    /**
     * 3.13 defines only f4indexno; a reason may be kept locally but must not be
     * transmitted.
     */
    public function test_reject_does_not_transmit_a_reason(): void
    {
        $this->client->admissions()->reject('S0123/0001/2023', 'Did not meet requirements');

        $body = $this->lastRequestBody();

        $this->assertStringContainsString('<f4indexno>S0123/0001/2023</f4indexno>', $body);
        $this->assertStringNotContainsString('Did not meet requirements', $body);
    }

    public function test_missing_mandatory_field_is_rejected_before_any_request_is_sent(): void
    {
        $record = $this->minimalRecordFor('/applicants/submitGraduates');
        unset($record['GPA']);

        try {
            $this->client->applicants()->submitGraduates([$record]);
            $this->fail('Expected a ValidationException for the missing GPA field.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('GPA', implode(' ', $e->getErrors()));
        }

        $this->assertSame([], $this->http->requests, 'No HTTP request should have been attempted.');
    }

    /**
     * `Males`/`Females` of zero are legitimate values on 3.7 and must not be
     * mistaken for missing fields.
     */
    public function test_zero_counts_satisfy_mandatory_field_validation(): void
    {
        $missing = EndpointSpec::missingMandatoryFields('/dashboard/populate', [
            'ProgrammeCode' => 'DM023',
            'Males' => 0,
            'Females' => '0',
        ]);

        $this->assertSame([], $missing);
    }

    /**
     * The spec's own casing is inconsistent between sections, so validation
     * must not reject a caller for choosing the other documented spelling.
     */
    public function test_mandatory_field_matching_is_case_insensitive(): void
    {
        $missing = EndpointSpec::missingMandatoryFields('/applicants/getStatus', [
            'programmecode' => 'DM023',
        ]);

        $this->assertSame([], $missing);
    }

    public function test_bulk_endpoint_rejects_an_empty_record_list(): void
    {
        $this->expectException(ValidationException::class);

        $this->client->applicants()->submitEnrolledStudents([]);
    }

    /**
     * Guards the regression directly: passing a nested collection must produce
     * an explanatory exception, never a raw TypeError from the XML builder.
     */
    public function test_nested_array_parameter_raises_an_explanatory_error(): void
    {
        $this->expectExceptionMessageMatches('/must be a scalar/');

        $this->client->makeRequest('/applicants/getStatus', [
            'students' => [['Fname' => 'Asha'], ['Fname' => 'Juma']],
        ]);
    }

    public function test_every_spec_endpoint_is_reachable_through_a_client_method(): void
    {
        $covered = [];

        foreach ($this->callEveryEndpoint() as $path) {
            $covered[] = $path;
        }

        $this->assertEqualsCanonicalizing(
            EndpointSpec::paths(),
            array_unique($covered),
            'Every one of the 35 v4.6 endpoints should be exercised by a client method.'
        );
    }

    /**
     * Drive one call per spec endpoint and report the path each one hit.
     *
     * @return list<string>
     */
    private function callEveryEndpoint(): array
    {
        $applicants = $this->client->applicants();
        $admissions = $this->client->admissions();

        $applicants->checkStatus('S0123/0001/2023');
        $applicants->add($this->minimalRecordFor('/applicants/add'));
        $applicants->submitProgrammeChoices($this->minimalRecordFor('/applicants/submitProgramme'));
        $applicants->resubmit($this->minimalRecordFor('/applicants/resubmit'));
        $admissions->confirm('S0123/0001/2023', 'CONF123456');
        $admissions->unconfirm('S0123/0001/2023', 'CONF123456');
        $this->client->dashboard()->populate('DM023', 10, 15);
        $admissions->getAdmitted('DM023');
        $admissions->getProgrammes();
        $applicants->getStatus('DM023');
        $applicants->getConfirmed('DM023');
        $admissions->requestConfirmationCode('S0123/0001/2023', '0712345678', 'a@example.ac.tz');
        $admissions->reject('S0123/0001/2023');
        $admissions->submitInternalTransfers([$this->minimalRecordFor('/admission/submitInternalTransfers')]);
        $admissions->submitInterInstitutionalTransfers([$this->minimalRecordFor('/admission/submitInterInstitutionalTransfers')]);
        $applicants->getVerificationStatus('DM023');
        $applicants->submitEnrolledStudents([$this->minimalRecordFor('/applicants/submitEnrolledStudents')]);
        $applicants->submitGraduates([$this->minimalRecordFor('/applicants/submitGraduates')]);
        $applicants->submitInstitutionStaff([$this->minimalRecordFor('/applicants/submitInstitutionStaff')]);
        $applicants->getInternalTransferStatus('DM023');
        $applicants->getInterInstitutionalTransferStatus('DM023');
        $admissions->restoreCancelledAdmission('S0123/0001/2023', 'DM023');
        $applicants->submitDropouts([$this->minimalRecordFor('/applicants/submitStudentsDropOuts')]);
        $applicants->submitPostponedStudents([$this->minimalRecordFor('/applicants/submitPostponedStudents')]);
        $applicants->submitAdmittedNonDegree([$this->minimalRecordFor('/applicants/submitAdmittedNonDegree')]);
        $applicants->getNonDegreeAdmittedStatus('DM023');
        $applicants->submitPostgraduateApplicants([$this->minimalRecordFor('/applicants/submitPostgraduateApplicants')]);
        $applicants->submitAdmittedPostgraduate([$this->minimalRecordFor('/applicants/submitAdmittedPostgraduate')]);
        $applicants->getPostgraduateAdmittedStatus('DM023');
        $applicants->submitPostgraduateTransfers([$this->minimalRecordFor('/applicants/submitPostgraduateTransfers')]);
        $applicants->getPostgraduateTransferStatus('DM023');
        $applicants->submitEnrolledPostgraduateStudents([$this->minimalRecordFor('/applicants/submitEnrolledPostgraduateStudents')]);
        $applicants->submitForeignApplicants([$this->minimalRecordFor('/applicants/submitForeignApplicants')]);
        $applicants->submitForeignAdmittedDirect([$this->minimalRecordFor('/applicants/submitForeignAdmittedDirect')]);
        $applicants->submitForeignAdmittedEquivalent([$this->minimalRecordFor('/applicants/submitForeignAdmittedEquivalent')]);

        return array_map(
            static fn (array $request): string => (string) parse_url((string) $request['url'], PHP_URL_PATH),
            $this->http->requests
        );
    }

    /**
     * Build a record carrying every mandatory field the spec declares for an
     * endpoint, so the test payload cannot silently drift out of step with the
     * table it is validating against.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function minimalRecordFor(string $endpoint, array $overrides = []): array
    {
        $record = [];

        foreach (EndpointSpec::mandatoryFields($endpoint) as $field) {
            $record[$field] = $this->sampleValueFor($field);
        }

        return array_merge($record, $overrides);
    }

    private function sampleValueFor(string $field): string
    {
        return match (strtolower($field)) {
            'f4indexno', 'otherf4indexno' => 'S0123/0001/2023',
            'f6indexno', 'otherf6indexno' => 'S0123/0001/2025',
            'gender' => 'M',
            'category' => 'A',
            'programmecode', 'currentprogrammecode', 'previousprogrammecode',
            'programmeadmitted', 'selectedprogrammes' => 'DM023',
            'emailaddress', 'email' => 'applicant@example.ac.tz',
            'mobilenumber' => '0712345678',
            'males', 'females' => '10',
            'dateofbirth' => '1998-02-28',
            'firstname', 'fname' => 'Asha',
            'surname' => 'Mushi',
            'yearofbirth', 'admissionyear', 'graduationyear', 'registrationyear',
            'yearterminated' => '2020',
            'yearfirstregistered', 'expectedcompletionyear' => '2018/2019',
            'gpa' => '3.8',
            'duration' => '24',
            'isyearrepeat' => 'No',
            default => 'VALUE',
        };
    }

    /**
     * Spec 3.3 §"Example request" — the shape a live probe against
     * api.tcu.go.tz confirmed on 2026-08-21.
     *
     * <ProgrammeAdmitted> is a SIBLING of the <RequestParameters> blocks and
     * precedes them. Nesting it inside a block returned 205 Invalid XML Request;
     * so did omitting it.
     */
    public function test_selected_submission_hoists_programme_admitted_above_the_blocks(): void
    {
        $this->client->applicants()->submitSelectedApplicants([
            $this->selectionRecord(['f4indexno' => 'S1012/0016/2018']),
            $this->selectionRecord(['f4indexno' => 'S1002/0018/2018', 'firstname' => 'Salma', 'Gender' => 'F']),
        ]);

        $body = $this->lastRequestBody();

        $this->assertSame(1, substr_count($body, '<ProgrammeAdmitted>'));
        $this->assertSame(2, substr_count($body, '<RequestParameters>'));
        $this->assertStringContainsString('<ProgrammeAdmitted>UD038</ProgrammeAdmitted>', $body);

        // Sibling, not child: the element closes before the first block opens.
        $this->assertLessThan(
            strpos($body, '<RequestParameters>'),
            strpos($body, '<ProgrammeAdmitted>'),
            'ProgrammeAdmitted must precede the RequestParameters blocks.'
        );
        $this->assertGreaterThan(
            strpos($body, '</ProgrammeAdmitted>'),
            strpos($body, '<RequestParameters>'),
            'ProgrammeAdmitted must not be nested inside a RequestParameters block.'
        );
    }

    /**
     * The element sequence inside a block is fixed. Any element out of the
     * documented order is a 205, so assert the whole sequence, not membership.
     */
    public function test_selected_submission_emits_the_documented_element_sequence(): void
    {
        $this->client->applicants()->submitSelectedApplicants([$this->selectionRecord()]);

        $expected = [
            'firstname', 'f4indexno', 'f6indexno', 'Gender', 'SelectedProgrammes',
            'MobileNumber', 'OtherMobileNumber', 'EmailAddress', 'Category',
            'AdmissionStatus', 'Reason', 'Nationality', 'Impairment', 'DateOfBirth',
            'NationalIdNumber', 'Otherf4indexno', 'Otherf6indexno',
        ];

        $this->assertSame($expected, $this->blockElementNames($this->lastRequestBody()));
    }

    /**
     * TCU refuses a request with a missing element rather than treating it as
     * optional. Every element ships, empty when we hold no value — this is the
     * same trap that made every spec 3.2 submission fail.
     */
    public function test_selected_submission_emits_every_element_even_when_empty(): void
    {
        $this->client->applicants()->submitSelectedApplicants([
            $this->selectionRecord([
                'OtherMobileNumber' => '',
                'NationalIdNumber' => '',
                'Otherf4indexno' => '',
                'Otherf6indexno' => '',
            ]),
        ]);

        $this->assertCount(17, $this->blockElementNames($this->lastRequestBody()));
    }

    /**
     * A refusal is an EMPTY <ProgrammeAdmitted>, still present. That is the only
     * thing distinguishing a not-selected applicant on this endpoint.
     */
    public function test_not_selected_submission_sends_an_empty_programme_admitted(): void
    {
        $this->client->applicants()->submitNotSelectedApplicants([
            $this->selectionRecord(['ProgrammeAdmitted' => 'UD038', 'SelectedProgrammes' => '']),
        ]);

        $body = $this->lastRequestBody();

        $this->assertMatchesRegularExpression('#<ProgrammeAdmitted\s*/>|<ProgrammeAdmitted></ProgrammeAdmitted>#', $body);
        $this->assertStringNotContainsString('<ProgrammeAdmitted>UD038', $body);
        // Courses may be unknown for a refused applicant; TCU still wants a value.
        $this->assertStringContainsString('<SelectedProgrammes>NOT-PROVIDED</SelectedProgrammes>', $body);
    }

    /**
     * One request carries ONE admitted programme. A group whose members disagree
     * is not one request, and posting them under whichever code came first would
     * tell TCU an applicant was admitted to a programme they never applied to.
     */
    public function test_a_group_with_two_admitted_programmes_is_refused_before_sending(): void
    {
        $this->expectException(ValidationException::class);

        try {
            $this->client->applicants()->submitSelectedApplicants([
                $this->selectionRecord(['ProgrammeAdmitted' => 'UD038']),
                $this->selectionRecord(['ProgrammeAdmitted' => 'UD023']),
            ]);
        } finally {
            $this->assertEmpty($this->http->requests, 'Nothing may be sent when the group is inconsistent.');
        }
    }

    /**
     * TCU truncates oversized selection requests silently, so the ceiling is
     * enforced here rather than discovered from TCU's records later.
     */
    public function test_an_oversized_selection_group_is_refused_before_sending(): void
    {
        $applicants = [];

        for ($i = 0; $i <= \MBLogik\TCUAPIClient\Resources\ApplicantResource::MAX_SELECTION_APPLICANTS_PER_REQUEST; $i++) {
            $applicants[] = $this->selectionRecord(['f4indexno' => sprintf('S1012/%04d/2018', $i)]);
        }

        $this->expectException(ValidationException::class);

        try {
            $this->client->applicants()->submitSelectedApplicants($applicants);
        } finally {
            $this->assertEmpty($this->http->requests);
        }
    }

    /**
     * Spec 3.6 reuses the 3.3 template minus <NationalIdNumber>, and spells the
     * name element `Firstname`.
     */
    public function test_resubmission_drops_the_national_id_and_capitalises_the_name_element(): void
    {
        $this->client->applicants()->resubmitSelectedApplicants([$this->selectionRecord()]);

        $names = $this->blockElementNames($this->lastRequestBody());

        $this->assertNotContains('NationalIdNumber', $names);
        $this->assertSame('Firstname', $names[0]);
        $this->assertCount(16, $names);
    }

    /**
     * A raw & anywhere in a value is a 205. Values are escaped, once.
     */
    public function test_ampersands_in_values_are_escaped_exactly_once(): void
    {
        $this->client->applicants()->submitSelectedApplicants([
            $this->selectionRecord(['EmailAddress' => 'a&b@example.com']),
        ]);

        $body = $this->lastRequestBody();

        $this->assertStringContainsString('<EmailAddress>a&amp;b@example.com</EmailAddress>', $body);
        $this->assertStringNotContainsString('&amp;amp;', $body);
    }

    /**
     * The element names of the FIRST <RequestParameters> block, in document order.
     *
     * @return list<string>
     */
    private function blockElementNames(string $body): array
    {
        $start = strpos($body, '<RequestParameters>');
        $this->assertNotFalse($start, 'No RequestParameters block in the request.');

        $block = substr($body, $start, (int) strpos($body, '</RequestParameters>') - $start);

        preg_match_all('/<([A-Za-z0-9_]+)\s*\/?>/', $block, $matches);

        return array_values(array_filter(
            $matches[1],
            static fn (string $name): bool => $name !== 'RequestParameters'
        ));
    }

    /**
     * A complete spec 3.3 applicant, taken from the specification's own example.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function selectionRecord(array $overrides = []): array
    {
        return array_merge([
            'firstname' => 'James',
            'f4indexno' => 'S1012/0016/2018',
            'f6indexno' => 'S1001/0563/2018',
            'Gender' => 'M',
            'SelectedProgrammes' => 'UD023, UD038, UD022',
            'MobileNumber' => '0766345678',
            'OtherMobileNumber' => '0766345678',
            'EmailAddress' => 'steve2014@hotmail.com',
            'Category' => 'A',
            'AdmissionStatus' => 'provisional admission',
            'Reason' => 'eligible',
            'Nationality' => 'Tanzanian',
            'Impairment' => 'None',
            'DateOfBirth' => '1980-12-09',
            'NationalIdNumber' => '19620228-00001-00001-19',
            'Otherf4indexno' => 'S0001/0001/2009',
            'Otherf6indexno' => 'S0001/0501/2009',
            'ProgrammeAdmitted' => 'UD038',
        ], $overrides);
    }

    private function lastRequestBody(): string
    {
        $this->assertNotEmpty($this->http->requests, 'Expected at least one HTTP request.');

        return (string) $this->http->requests[array_key_last($this->http->requests)]['body'];
    }
}
