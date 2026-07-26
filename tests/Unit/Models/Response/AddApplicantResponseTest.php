<?php

declare(strict_types=1);

namespace MBLogik\TCUAPIClient\Tests\Unit\Models\Response;

use MBLogik\TCUAPIClient\Models\Response\AddApplicantResponse;
use MBLogik\TCUAPIClient\Tests\TestCase;

/**
 * Unit coverage for AddApplicantResponse's actual API.
 *
 * The previous revision of this file asserted a demographic accessor family —
 * getFullName(), isFemale(), getAge(), isForeignApplicant(), isLocalApplicant(),
 * isGovernmentApplicant(), wasAddedToday(), getApplicantSummary(),
 * getYearOfBirth() — that the class does not implement and that TCU could not
 * populate anyway: spec 3.2 returns exactly three fields, f4indexno,
 * StatusCode and StatusDescription. Those 16 tests could never have passed.
 */
class AddApplicantResponseTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    private function response(array $overrides = []): AddApplicantResponse
    {
        return new AddApplicantResponse(array_merge([
            'status_code' => 200,
            'status_description' => 'Success',
            'message' => 'Applicant added successfully',
            'form_four_index_number' => 'S0123/0001/2023',
            'applicant_id' => 'APP123456',
            'registration_number' => 'REG/2025/0001',
            'application_status' => 'accepted',
            'timestamp' => '2025-01-09 10:00:00',
        ], $overrides));
    }

    public function test_it_exposes_the_core_response_fields(): void
    {
        $response = $this->response();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Success', $response->getStatusDescription());
        $this->assertSame('Applicant added successfully', $response->getMessage());
        $this->assertSame('S0123/0001/2023', $response->getFormFourIndexNumber());
        $this->assertSame('APP123456', $response->getApplicantId());
        $this->assertSame('REG/2025/0001', $response->getRegistrationNumber());
        $this->assertSame('accepted', $response->getApplicationStatus());
        $this->assertSame('2025-01-09 10:00:00', $response->getTimestamp());
    }

    public function test_a_2xx_status_code_is_a_success(): void
    {
        $this->assertTrue($this->response()->isSuccess());
        $this->assertFalse($this->response()->isError());
    }

    public function test_a_non_2xx_status_code_is_an_error(): void
    {
        $response = $this->response(['status_code' => 500]);

        $this->assertFalse($response->isSuccess());
        $this->assertTrue($response->isError());
    }

    public function test_it_is_successfully_added_only_with_an_applicant_id(): void
    {
        $this->assertTrue($this->response()->isSuccessfullyAdded());
        $this->assertFalse($this->response(['applicant_id' => null])->isSuccessfullyAdded());
        $this->assertFalse($this->response(['status_code' => 400])->isSuccessfullyAdded());
    }

    public function test_it_reports_validation_errors(): void
    {
        $this->assertFalse($this->response()->hasValidationErrors());
        $this->assertSame([], $this->response()->getValidationErrors());

        $response = $this->response(['validation_errors' => ['Gender is required']]);

        $this->assertTrue($response->hasValidationErrors());
        $this->assertSame(['Gender is required'], $response->getValidationErrors());
    }

    public function test_it_reports_warnings(): void
    {
        $this->assertFalse($this->response()->hasWarnings());

        $response = $this->response(['warnings' => ['Name differs from NECTA records']]);

        $this->assertTrue($response->hasWarnings());
        $this->assertSame(['Name differs from NECTA records'], $response->getWarnings());
    }

    public function test_it_detects_a_duplicate(): void
    {
        $this->assertFalse($this->response()->isDuplicate());
        $this->assertFalse($this->response(['duplicate_check_result' => ['is_duplicate' => false]])->isDuplicate());
        $this->assertTrue($this->response(['duplicate_check_result' => ['is_duplicate' => true]])->isDuplicate());
    }

    public function test_a_pending_review_status_requires_manual_review(): void
    {
        $this->assertFalse($this->response()->requiresManualReview());
        $this->assertTrue($this->response(['application_status' => 'pending_review'])->requiresManualReview());
        $this->assertTrue($this->response(['application_status' => 'PENDING_REVIEW'])->requiresManualReview());
    }

    public function test_it_can_proceed_only_when_added_and_not_held_for_review(): void
    {
        $this->assertTrue($this->response()->canProceedToNext());
        $this->assertFalse($this->response(['application_status' => 'pending_review'])->canProceedToNext());
        $this->assertFalse($this->response(['applicant_id' => null])->canProceedToNext());
    }

    public function test_it_exposes_next_steps(): void
    {
        $this->assertSame([], $this->response()->getNextSteps());
        $this->assertSame(
            ['Submit programme choices'],
            $this->response(['next_steps' => ['Submit programme choices']])->getNextSteps()
        );
    }

    public function test_the_add_summary_reflects_every_predicate(): void
    {
        $summary = $this->response()->getAddSummary();

        $this->assertSame([
            'successfully_added' => true,
            'applicant_id' => 'APP123456',
            'registration_number' => 'REG/2025/0001',
            'has_validation_errors' => false,
            'has_warnings' => false,
            'is_duplicate' => false,
            'requires_manual_review' => false,
            'can_proceed_to_next' => true,
        ], $summary);
    }

    public function test_the_add_summary_reflects_a_held_record(): void
    {
        $summary = $this->response([
            'application_status' => 'pending_review',
            'warnings' => ['Name mismatch'],
        ])->getAddSummary();

        $this->assertTrue($summary['requires_manual_review']);
        $this->assertTrue($summary['has_warnings']);
        $this->assertFalse($summary['can_proceed_to_next']);
    }
}
