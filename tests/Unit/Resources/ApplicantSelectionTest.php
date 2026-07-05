<?php

declare(strict_types=1);

/**
 * TCU API Client - Applicant selection submission tests.
 *
 * Covers submitSelectedApplicant / submitNotSelectedApplicant /
 * resubmitSelectedApplicant, which model TCU's selected-vs-not-selected
 * applicant submission (empty <ProgrammeAdmitted> denotes not-selected).
 */

namespace MBLogik\TCUAPIClient\Tests\Unit\Resources;

use MBLogik\TCUAPIClient\Client\TCUAPIClient;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Resources\ApplicantResource;
use PHPUnit\Framework\TestCase;

class ApplicantSelectionTest extends TestCase
{
    private ApplicantResource $resource;

    /** @var array{0:string,1:array}|null Last [endpoint, params] passed to makeRequest. */
    private ?array $captured = null;

    protected function setUp(): void
    {
        $mockClient = $this->createMock(TCUAPIClient::class);
        $mockClient->method('makeRequest')->willReturnCallback(
            function (string $endpoint, array $params = []) {
                $this->captured = [$endpoint, $params];

                return ['ResponseParameters' => ['StatusCode' => '200', 'StatusDescription' => 'OK']];
            }
        );

        $this->resource = new ApplicantResource($mockClient);
    }

    /** @return array<string,mixed> */
    private function baseApplicant(): array
    {
        return [
            'f4indexno' => 'S0123/0001/2020',
            'f6indexno' => 'S0123/0001/2022',
            'Gender' => 'M',
            'SelectedProgrammes' => 'UD023,UD024',
            'Category' => 'A',
        ];
    }

    /** @return array<string,mixed> The single prepared applicant sent to TCU. */
    private function sentApplicant(): array
    {
        $this->assertNotNull($this->captured, 'makeRequest was not called');

        return $this->captured[1][0];
    }

    public function testSubmitSelectedApplicantPostsAdmittedProgrammeToSubmitProgramme(): void
    {
        $this->resource->submitSelectedApplicant(
            $this->baseApplicant() + ['ProgrammeAdmitted' => 'UD023']
        );

        $this->assertSame('/applicants/submitProgramme', $this->captured[0]);
        $sent = $this->sentApplicant();
        $this->assertSame('UD023', $sent['ProgrammeAdmitted']);
        $this->assertSame('provisional admission', $sent['AdmissionStatus']);
        $this->assertSame('Qualified', $sent['Reason']);
    }

    public function testSubmitNotSelectedApplicantSendsEmptyProgrammeAdmitted(): void
    {
        // Even if a ProgrammeAdmitted is passed, a not-selected submission clears it.
        $this->resource->submitNotSelectedApplicant(
            $this->baseApplicant() + ['ProgrammeAdmitted' => 'UD023']
        );

        $this->assertSame('/applicants/submitProgramme', $this->captured[0]);
        $sent = $this->sentApplicant();
        $this->assertArrayHasKey('ProgrammeAdmitted', $sent);
        $this->assertSame('', $sent['ProgrammeAdmitted']);
        $this->assertSame('provisional', $sent['AdmissionStatus']);
        $this->assertSame('Eligible', $sent['Reason']);
    }

    public function testNotSelectedApplicantDefaultsSelectedProgrammesToNotProvided(): void
    {
        $applicant = $this->baseApplicant();
        unset($applicant['SelectedProgrammes']);

        $this->resource->submitNotSelectedApplicant($applicant);

        $this->assertSame('NOT-PROVIDED', $this->sentApplicant()['SelectedProgrammes']);
    }

    public function testResubmitSelectedApplicantPostsToResubmitEndpoint(): void
    {
        $this->resource->resubmitSelectedApplicant(
            $this->baseApplicant() + ['ProgrammeAdmitted' => 'UD023']
        );

        $this->assertSame('/applicants/resubmit', $this->captured[0]);
        $this->assertSame('UD023', $this->sentApplicant()['ProgrammeAdmitted']);
    }

    public function testSubmitSelectedApplicantRequiresProgrammeAdmitted(): void
    {
        $this->expectException(ValidationException::class);

        $this->resource->submitSelectedApplicant($this->baseApplicant());
    }

    public function testCategoryDerivedFromCertTypeWhenNotProvided(): void
    {
        $applicant = $this->baseApplicant();
        unset($applicant['Category']);
        $applicant['CertType'] = 'avn';
        $applicant['ProgrammeAdmitted'] = 'UD023';

        $this->resource->submitSelectedApplicant($applicant);

        $this->assertSame('D', $this->sentApplicant()['Category']);
    }

    public function testCategoryForCertTypeMapping(): void
    {
        $this->assertSame('D', ApplicantResource::categoryForCertType('avn'));
        $this->assertSame('A', ApplicantResource::categoryForCertType('acsee'));
        $this->assertSame('A', ApplicantResource::categoryForCertType('ACSEE-EQUIV'));
        $this->assertSame('R', ApplicantResource::categoryForCertType('rpl'));
        $this->assertSame('F', ApplicantResource::categoryForCertType('open'));
        $this->assertSame('B', ApplicantResource::categoryForCertType('bachelor'));
        $this->assertSame('D', ApplicantResource::categoryForCertType('something-unknown'));
    }
}
