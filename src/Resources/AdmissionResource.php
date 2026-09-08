<?php

/**
 * TCU API Client - Admission Resource
 * 
 * Resource class for handling admission-related API operations in the TCU system.
 * Provides methods for confirming admissions, managing admission status,
 * handling transfers, and processing admission-related operations.
 * 
 * @package    MBLogik\TCUAPIClient\Resources
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Resource class for admission management and confirmation operations
 */

namespace MBLogik\TCUAPIClient\Resources;

use MBLogik\TCUAPIClient\Utils\ValidationHelper;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Models\Response\AdmittedApplicantTcuResponse;
use MBLogik\TCUAPIClient\Models\Response\ConfirmAdmissionTcuResponse;

class AdmissionResource extends BaseResource
{
    /**
     * Confirm applicant selection (3.4)
     * 
     * Usage Context: Undergraduate admission
     * Description: Each applicant with multiple selections shall use a TCU provided 
     * token/code to confirm selection to ONLY one HLI, and the same shall be confirmed with TCU
     * 
     * @param string $f4indexno Form four index number
     * @param string $confirmationCode TCU provided confirmation code
     * @return ConfirmAdmissionTcuResponse
     */
    public function confirm(string $f4indexno, string $confirmationCode): ConfirmAdmissionTcuResponse
    {
        // Validate input
        $errors = [];
        
        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            $errors[] = "Invalid F4 Index Number format";
        }
        
        if (!$this->validateConfirmationCode($confirmationCode)) {
            $errors[] = "Invalid confirmation code format";
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Validation failed", $errors);
        }
        
        // Prepare request parameters
        $requestParameters = [
            'f4indexno' => $f4indexno,
            'ConfirmationCode' => $confirmationCode
        ];
        
        // Make API request
        $response = $this->client->makeRequest('/admission/confirm', $requestParameters);
        
        // Return structured response object
        $responseData = $response['ResponseParameters'] ?? $response;
        $responseData['ConfirmationCode'] = $confirmationCode; // Include original confirmation code
        return new ConfirmAdmissionTcuResponse($responseData);
    }
    
    /**
     * Validate confirmation code format
     * TCU sends confirmation codes to applicants which may be mixed alphanumeric
     * with uppercase or lowercase letters. Only requirements:
     * - Must not be empty
     * - Must not be exactly 4 characters (to avoid conflicts with other codes)
     */
    private function validateConfirmationCode(string $confirmationCode): bool
    {
        // Check if empty
        if (empty(trim($confirmationCode))) {
            return false;
        }
        
        // Check if exactly 4 characters (not allowed)
        if (strlen($confirmationCode) === 4) {
            return false;
        }
        
        // Allow any alphanumeric characters with uppercase or lowercase letters
        return preg_match('/^[a-zA-Z0-9]+$/', $confirmationCode) === 1;
    }
    
    /**
     * Unconfirm admission (3.5)
     * 
     * Usage Context: Undergraduate admission
     * Description: An applicant that had confirmed can reject the admission via 
     * the respective HLI online system, and the same shall be passed on to TCU
     * 
     * @param string $f4indexno Form four index number
     * @param string $confirmationCode TCU provided confirmation code
     * @return array
     */
    public function unconfirm(string $f4indexno, string $confirmationCode): array
    {
        // Validate input
        $errors = [];
        
        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            $errors[] = "Invalid F4 Index Number format";
        }
        
        if (!$this->validateConfirmationCode($confirmationCode)) {
            $errors[] = "Invalid confirmation code format";
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Validation failed", $errors);
        }
        
        // Prepare request parameters
        $requestParameters = [
            'f4indexno' => $f4indexno,
            'ConfirmationCode' => $confirmationCode
        ];
        
        return $this->client->makeRequest('/admission/unconfirm', $requestParameters);
    }
    
    /**
     * Get admitted applicants (3.8)
     * 
     * Usage Context: Undergraduate admission
     * Description: Download a list of applicants admitted to a specific programme
     * with their contact details and admission status
     * 
     * @param string $programmeCode Programme code (e.g., DM023)
     * @return AdmittedApplicantTcuResponse[]
     */
    public function getAdmitted(string $programmeCode): array
    {
        // Alphanumeric only — the spec defines no pattern for a programme code,
        // and institutions really do use shapes like UDZ001 or PMS0012 that a
        // two-letters-three-digits rule would reject before sending.
        if (!ValidationHelper::validateProgrammeCode($programmeCode)) {
            throw new ValidationException("Invalid programme code format", [
                "Programme code '{$programmeCode}' must be alphanumeric",
            ]);
        }
        
        // Prepare request parameters matching the exact API specification
        $requestParameters = [
            'ProgrammeCode' => $programmeCode
        ];
        
        // Make API request
        $response = $this->client->makeRequest('/admission/getAdmitted', $requestParameters);
        
        // Convert response to array of AdmittedApplicantTcuResponse objects
        return $this->parseAdmittedApplicantsResponse($response, $programmeCode);
    }
    
    /**
     * Parse admitted applicants response into structured objects
     * 
     * @param array $response Raw API response
     * @param string $programmeCode Programme code for context
     * @return AdmittedApplicantTcuResponse[]
     */
    private function parseAdmittedApplicantsResponse(array $response, string $programmeCode): array
    {
        $admittedApplicants = [];
        
        // Check if response has applicant data
        if (!isset($response['ResponseParameters']['Applicant'])) {
            return $admittedApplicants; // Return empty array if no applicants
        }
        
        $applicantData = $response['ResponseParameters']['Applicant'];
        
        // Handle both single applicant and multiple applicants
        if (isset($applicantData['f4indexno'])) {
            // Single applicant - wrap in array for consistent processing
            $applicantData = [$applicantData];
        }
        
        // Convert each applicant to AdmittedApplicantTcuResponse object
        foreach ($applicantData as $applicant) {
            $admittedApplicants[] = new AdmittedApplicantTcuResponse($applicant, $programmeCode);
        }
        
        return $admittedApplicants;
    }
    
    /**
     * Get programmes with admitted candidates (3.9)
     * 
     * Usage Context: Undergraduate admission
     * Description: Download a list of programme codes for programmes with selected applicants
     * 
     * @return array
     */
    public function getProgrammes(): array
    {
        // 3.9 carries no request payload — the UsernameToken header is the
        // whole request. Earlier revisions sent a bogus <operation> element
        // that appears nowhere in the specification.
        return $this->post('/admission/getProgrammes', []);
    }

    /**
     * Get applicants' admission status (3.10)
     *
     * @param string $programmeCode
     * @return array
     */
    public function getStatus(string $programmeCode): array
    {
        return $this->postRecord('/applicants/getStatus', [
            'ProgrammeCode' => $programmeCode
        ]);
    }

    /**
     * Get a list of confirmed applicants (3.11)
     *
     * @param string $programmeCode
     * @return array
     */
    public function getConfirmed(string $programmeCode): array
    {
        return $this->postRecord('/applicants/getConfirmed', [
            'ProgrammeCode' => $programmeCode
        ]);
    }

    /**
     * Request confirmation code for a multiple-admission applicant (3.12)
     *
     * TCU delivers the code to the applicant over both channels, so the spec
     * makes MobileNumber and EmailAddress mandatory alongside the index number
     * (see response codes 222/223). Earlier revisions sent only a
     * <form_four_index_number> element, which is not a field TCU defines.
     *
     * @param string $f4indexno    Form four index number
     * @param string $mobileNumber Applicant's mobile number
     * @param string $emailAddress Applicant's email address
     * @return array
     */
    public function requestConfirmationCode(
        string $f4indexno,
        string $mobileNumber,
        string $emailAddress
    ): array {
        return $this->postRecord('/admission/requestConfirmationCode', [
            'f4indexno' => $f4indexno,
            'MobileNumber' => self::normaliseMobileNumber($mobileNumber),
            'EmailAddress' => $emailAddress,
        ]);
    }

    /**
     * TCU's `MobileNumber` is String(12): `255XXXXXXXXX`, no plus.
     *
     * Anything else is REJECTED with an HTTP 500 and an empty body -- no
     * StatusCode, no description, nothing that reads like a validation error.
     * On MS TCDC that silently failed all 13 production attempts, so no
     * applicant holding a multiple admission could be sent a confirmation code
     * and none of them could confirm or register.
     *
     *   +255667368335  (13) -> 500          255667368335 (12) -> 200, code sent
     *   0694605294     (10) -> 500
     *
     * Verified live on 2026-09-08: the same applicant that had failed
     * repeatedly returned StatusCode 223, "Confirmation code has been sent to
     * your email address and mobile number", the moment the number was 12
     * characters.
     *
     * Normalised HERE rather than at each call site because it is the wire
     * format the spec mandates, not a caller's preference -- a second caller
     * would otherwise reintroduce the same outage. Mirrors what OSIM does
     * (`format_phone_number()`), which is why the confirmation flow has always
     * worked there.
     *
     * A number that is neither a Tanzanian local nor a 255 number is passed
     * through untouched: guessing a country code onto a foreign number would
     * send somebody's confirmation code to a stranger.
     */
    public static function normaliseMobileNumber(string $mobileNumber): string
    {
        $digits = preg_replace('/[^0-9]/', '', $mobileNumber) ?? '';

        // 0XXXXXXXXX -> 255XXXXXXXXX
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '255'.substr($digits, 1);
        }

        // Already 255XXXXXXXXX, with or without a leading + that is now gone.
        if (strlen($digits) === 12 && str_starts_with($digits, '255')) {
            return $digits;
        }

        // Anything else: strip formatting only, and let TCU judge it.
        return $digits !== '' ? $digits : $mobileNumber;
    }

    /**
     * Cancel/Reject admission (3.13)
     *
     * @param string $f4indexno Form four index number
     * @param string $reason    Retained for backward compatibility and local
     *                          audit logging only. TCU defines no reason field
     *                          on this endpoint, so it is deliberately NOT sent.
     * @return array
     */
    public function reject(string $f4indexno, string $reason = ''): array
    {
        return $this->postRecord('/admission/reject', [
            'f4indexno' => $f4indexno,
        ]);
    }

    /**
     * Submit internal transfers (3.14)
     *
     * @param list<array<string, mixed>> $transfers Array of internal transfer data
     * @return array
     */
    public function submitInternalTransfers(array $transfers): array
    {
        return $this->postRecords('/admission/submitInternalTransfers', $transfers);
    }

    /**
     * Submit inter-institutional transfers (3.15)
     *
     * @param list<array<string, mixed>> $transfers Array of inter-institutional transfer data
     * @return array
     */
    public function submitInterInstitutionalTransfers(array $transfers): array
    {
        return $this->postRecords('/admission/submitInterInstitutionalTransfers', $transfers);
    }

    /**
     * Restore a cancelled admission (3.22)
     *
     * The spec pairs the index number with the programme the admission is being
     * restored into — TCU answers 228 NOT CANCELLED ADMISSION HERE when the
     * applicant has no cancelled admission in that specific programme. Earlier
     * revisions sent a free-text <reason> in the programme's place.
     *
     * @param string $f4indexno     Form four index number
     * @param string $programmeCode Programme code per the Undergraduate Admissions Guidebook
     * @return array
     */
    public function restoreCancelledAdmission(string $f4indexno, string $programmeCode): array
    {
        return $this->postRecord('/admission/restoreCancelledAdmission', [
            'f4indexno' => $f4indexno,
            'ProgrammeCode' => $programmeCode,
        ]);
    }
}