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

    /** @var array{0:string,1:array,2:array}|null Last [endpoint, blocks, requestElements] passed to makeRequest. */
    private ?array $captured = null;

    protected function setUp(): void
    {
        $mockClient = $this->createMock(TCUAPIClient::class);
        $mockClient->method('makeRequest')->willReturnCallback(
            function (string $endpoint, array $params = [], string $method = 'POST', array $requestElements = []) {
                $this->captured = [$endpoint, $params, $requestElements];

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

    /**
     * Elements posted at <Request> level, as siblings of the RequestParameters
     * blocks. ProgrammeAdmitted lives here — spec 3.3's example request places it
     * there, and a live probe on 2026-08-21 answered 205 Invalid XML Request when
     * it was nested inside a block instead.
     *
     * @return array<string,mixed>
     */
    private function sentRequestElements(): array
    {
        $this->assertNotNull($this->captured, 'makeRequest was not called');

        return $this->captured[2];
    }

    public function testSubmitSelectedApplicantPostsAdmittedProgrammeToSubmitProgramme(): void
    {
        $this->resource->submitSelectedApplicant(
            $this->baseApplicant() + ['ProgrammeAdmitted' => 'UD023']
        );

        $this->assertSame('/applicants/submitProgramme', $this->captured[0]);
        $this->assertSame('UD023', $this->sentRequestElements()['ProgrammeAdmitted']);

        $sent = $this->sentApplicant();
        $this->assertArrayNotHasKey('ProgrammeAdmitted', $sent, 'ProgrammeAdmitted is a sibling, never a block member.');
        $this->assertSame('provisional admission', $sent['AdmissionStatus']);
        // The spec sample's own literal. 'Qualified' appears nowhere in TCU's
        // documentation — it was this library's invention.
        $this->assertSame('eligible', $sent['Reason']);
    }

    public function testSubmitNotSelectedApplicantSendsEmptyProgrammeAdmitted(): void
    {
        // Even if a ProgrammeAdmitted is passed, a not-selected submission clears it.
        $this->resource->submitNotSelectedApplicant(
            $this->baseApplicant() + ['ProgrammeAdmitted' => 'UD023']
        );

        $this->assertSame('/applicants/submitProgramme', $this->captured[0]);

        // Present but empty: that is the whole signal for "not selected".
        $elements = $this->sentRequestElements();
        $this->assertArrayHasKey('ProgrammeAdmitted', $elements);
        $this->assertSame('', $elements['ProgrammeAdmitted']);

        $sent = $this->sentApplicant();
        // Previously 'provisional' / 'Eligible' — which told TCU a REFUSED
        // applicant held a provisional admission and met the entry criteria.
        $this->assertSame('Not Admitted', $sent['AdmissionStatus']);
        $this->assertSame('not eligible', $sent['Reason']);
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
        $this->assertSame('UD023', $this->sentRequestElements()['ProgrammeAdmitted']);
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
