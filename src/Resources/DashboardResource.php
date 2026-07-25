<?php

/**
 * TCU API Client - Dashboard Resource
 * 
 * Resource class for handling dashboard-related API operations in the TCU system.
 * Provides methods for populating dashboard statistics, retrieving admission summaries,
 * and managing enrollment statistics and reporting data.
 * 
 * @package    MBLogik\TCUAPIClient\Resources
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Resource class for dashboard statistics and reporting operations
 */

namespace MBLogik\TCUAPIClient\Resources;

use MBLogik\TCUAPIClient\Utils\ValidationHelper;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Models\Response\DashboardPopulateTcuResponse;

class DashboardResource extends BaseResource
{
    /**
     * Populate dashboard with programme statistics (3.7)
     * 
     * Usage Context: Undergraduate admission
     * Description: Update latest application statistics to the TCU dashboard (update once a day)
     * i.e. programme code, number of males and number of females
     * 
     * @param string $programmeCode Programme code (e.g., DM038)
     * @param int $males Number of male applicants
     * @param int $females Number of female applicants
     * @return DashboardPopulateTcuResponse
     */
    public function populate(string $programmeCode, int $males, int $females): DashboardPopulateTcuResponse
    {
        // Validate programme code format (allows both UD and DM prefixes)
        if (!preg_match('/^[A-Z]{2}[0-9]{3}$/', $programmeCode)) {
            throw new ValidationException("Invalid programme code format. Expected format: XX000 (e.g., DM038, UD023)");
        }
        
        // Validate numeric values
        if ($males < 0) {
            throw new ValidationException("Male count must be non-negative");
        }
        
        if ($females < 0) {
            throw new ValidationException("Female count must be non-negative");
        }
        
        // Prepare request parameters matching the exact API specification
        $requestParameters = [
            'ProgrammeCode' => $programmeCode,
            'Males' => (string)$males,
            'Females' => (string)$females
        ];
        
        // Make API request
        $response = $this->client->makeRequest('/dashboard/populate', $requestParameters);
        
        // Return structured response object
        return new DashboardPopulateTcuResponse($response['ResponseParameters'] ?? $response, $males, $females);
    }
    
    /**
     * Request confirmation code (3.12)
     *
     * Usage Context: Undergraduate admission
     * Description: An applicant that had multiple admission can request confirmation code
     * via the respective HLI online system, and the same shall be passed on to TCU
     *
     * The endpoint lives on the admission resource in spec v4.6; this method is
     * kept as a convenience alias and simply forwards there so both call sites
     * build the same, spec-correct payload.
     *
     * @param string $f4indexno    Form four index number
     * @param string $mobileNumber Applicant's mobile number (mandatory per 3.12)
     * @param string $emailAddress Applicant's email address (mandatory per 3.12)
     * @return array
     */
    public function requestConfirmationCode(
        string $f4indexno,
        string $mobileNumber,
        string $emailAddress
    ): array {
        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            throw new ValidationException("Invalid F4 Index Number format");
        }

        return $this->client->admissions()
            ->requestConfirmationCode($f4indexno, $mobileNumber, $emailAddress);
    }

    /**
     * Cancel/Reject admission (3.13)
     *
     * Usage Context: Undergraduate admission
     * Description: An applicant that had been admitted can cancel his admission
     * via the respective HLI online system, and the same shall be passed on to TCU
     *
     * @param string $f4indexno Form four index number
     * @param string $reason    Kept for local audit logging; TCU defines no
     *                          reason field on 3.13, so it is not transmitted.
     * @return array
     */
    public function reject(string $f4indexno, string $reason = ''): array
    {
        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            throw new ValidationException("Invalid F4 Index Number format");
        }

        return $this->client->admissions()->reject($f4indexno, $reason);
    }

    /**
     * ------------------------------------------------------------------------
     * NOT PART OF THE TCU API — DO NOT USE IN NEW CODE
     * ------------------------------------------------------------------------
     *
     * `/dashboard/getStats` does not exist. The Integrated Admission System
     * exposes exactly ONE dashboard endpoint, `/dashboard/populate` (spec 3.7),
     * and it is write-only: HEIs push application counts up to TCU, they do not
     * read statistics back down. Calling this will hit a 404 at api.tcu.go.tz.
     *
     * Retained only so existing call sites keep compiling. Build the numbers you
     * need from your own institutional data instead.
     *
     * @deprecated Fabricated endpoint; absent from spec v4.6 (July 2026).
     *
     * @param string|null $programmeCode Optional programme code filter
     * @return array
     */
    public function getStats(?string $programmeCode = null): array
    {
        $data = [];

        if ($programmeCode) {
            $data['programme_code'] = $programmeCode;
        }

        return $this->post('/dashboard/getStats', $data);
    }

    /**
     * ------------------------------------------------------------------------
     * NOT PART OF THE TCU API — DO NOT USE IN NEW CODE
     * ------------------------------------------------------------------------
     *
     * `/dashboard/getAdmissionSummary` does not exist; neither does an
     * `academic_year` request field anywhere in the specification. For a real
     * per-programme admitted list use AdmissionResource::getAdmitted() (3.8), or
     * AdmissionResource::getProgrammes() (3.9) for the programme roll-up.
     *
     * @deprecated Fabricated endpoint; absent from spec v4.6 (July 2026).
     *
     * @param string $academicYear
     * @param string|null $programmeCode Optional programme filter
     * @return array
     */
    public function getAdmissionSummary(string $academicYear, ?string $programmeCode = null): array
    {
        $data = [
            'academic_year' => $academicYear
        ];

        if ($programmeCode) {
            $data['programme_code'] = $programmeCode;
        }

        return $this->post('/dashboard/getAdmissionSummary', $data);
    }

    /**
     * ------------------------------------------------------------------------
     * NOT PART OF THE TCU API — DO NOT USE IN NEW CODE
     * ------------------------------------------------------------------------
     *
     * `/dashboard/getEnrollmentStats` does not exist. Enrolment flows one way
     * only: push via ApplicantResource::submitEnrolledStudents() (3.17) and
     * submitEnrolledPostgraduateStudents() (3.32). TCU publishes no enrolment
     * statistics endpoint.
     *
     * @deprecated Fabricated endpoint; absent from spec v4.6 (July 2026).
     *
     * @param string $programmeCode
     * @param string|null $academicYear
     * @return array
     */
    public function getEnrollmentStats(string $programmeCode, ?string $academicYear = null): array
    {
        $data = [
            'programme_code' => $programmeCode
        ];

        if ($academicYear) {
            $data['academic_year'] = $academicYear;
        }

        return $this->post('/dashboard/getEnrollmentStats', $data);
    }
}