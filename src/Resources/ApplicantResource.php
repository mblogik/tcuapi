<?php

/**
 * TCU API Client - Applicant Resource
 * 
 * Resource class for handling applicant-related API operations in the TCU system.
 * Provides methods for checking status, adding applicants, submitting programmes,
 * and managing various applicant lifecycle operations including enrollment and graduation.
 * 
 * @package    MBLogik\TCUAPIClient\Resources
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Resource class for comprehensive applicant management operations
 */

namespace MBLogik\TCUAPIClient\Resources;

use MBLogik\TCUAPIClient\Models\Data\Applicant;
use MBLogik\TCUAPIClient\Models\Request\CheckStatusRequest;
use MBLogik\TCUAPIClient\Models\Request\AddApplicantRequest;
use MBLogik\TCUAPIClient\Models\Request\SubmitProgrammeRequest;
use MBLogik\TCUAPIClient\Models\Response\CheckStatusResponse;
use MBLogik\TCUAPIClient\Models\Response\AddApplicantResponse;
use MBLogik\TCUAPIClient\Authentication\UsernameToken;
use MBLogik\TCUAPIClient\Authentication\AuthenticationManager;
use MBLogik\TCUAPIClient\Xml\RequestBuilder;
use MBLogik\TCUAPIClient\Xml\ResponseParser;
use MBLogik\TCUAPIClient\Utils\ValidationHelper;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;
use MBLogik\TCUAPIClient\Models\Response\CheckStatusTcuResponse;
use MBLogik\TCUAPIClient\Models\Response\AddApplicantTcuResponse;
use MBLogik\TCUAPIClient\Models\Response\SubmitProgrammeTcuResponse;

class ApplicantResource extends BaseResource
{

    /**
     * Accept either one applicant record or a list of them.
     *
     * A list (sequential integer keys) is passed through; anything else is
     * treated as a single record and wrapped. Keying the decision off the
     * presence of `f4indexno` — as earlier revisions did — meant a single
     * record that simply omitted that field was mistaken for a list, and each
     * of its string values was then handed to the per-record validator as if
     * it were an applicant.
     *
     * @return list<array<string, mixed>>
     *
     * @throws ValidationException when given anything that is not an array
     */
    private static function normaliseApplicantList(mixed $applicantData): array
    {
        if (! is_array($applicantData)) {
            throw new ValidationException('Applicant data must be an array', [
                sprintf('Expected an applicant record or a list of them; got %s', get_debug_type($applicantData)),
            ]);
        }

        if ($applicantData === []) {
            return [];
        }

        return array_is_list($applicantData) ? array_values($applicantData) : [$applicantData];
    }
    /**
     * Check applicant status in TCU database (3.1)
     * 
     * Usage Context: Undergraduate admission
     * Description: Check the applicant status in TCU database to determine whether 
     * the applicant is a prior admitted student, discontinued, graduated or already 
     * admitted applicant (subsequent rounds after first round)
     * 
     * @param string|array $f4indexno Single F4 index number or array of multiple F4 index numbers
     * @return CheckStatusTcuResponse|CheckStatusTcuResponse[]
     */
    public function checkStatus($f4indexno)
    {
        // Handle both single and multiple F4 index numbers
        if (is_string($f4indexno)) {
            $f4indexNumbers = [$f4indexno];
        } elseif (is_array($f4indexno)) {
            $f4indexNumbers = $f4indexno;
        } else {
            throw new ValidationException("F4 index number must be string or array");
        }
        
        // Validate all F4 index numbers
        $errors = [];
        foreach ($f4indexNumbers as $index => $f4index) {
            if (!ValidationHelper::validateF4IndexNo($f4index)) {
                $errors[] = "Invalid F4 Index Number format at position $index: $f4index";
            }
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Validation failed", $errors);
        }
        
        // Prepare request parameters - handle multiple f4indexno
        $requestParameters = [];
        if (count($f4indexNumbers) === 1) {
            $requestParameters['f4indexno'] = $f4indexNumbers[0];
        } else {
            $requestParameters['f4indexno'] = $f4indexNumbers;
        }
        
        // Make API request
        $response = $this->client->makeRequest('/applicants/checkStatus', $requestParameters);
        
        // Convert response to structured objects
        return $this->parseCheckStatusResponse($response, $f4indexNumbers);
    }
    
    /**
     * Parse check status response into structured objects
     * 
     * @param array $response Raw API response
     * @param array $f4indexNumbers Original F4 index numbers requested
     * @return CheckStatusTcuResponse|CheckStatusTcuResponse[]
     */
    private function parseCheckStatusResponse(array $response, array $f4indexNumbers)
    {
        $results = [];
        
        // Handle response structure
        if (isset($response['ResponseParameters'])) {
            $responseData = $response['ResponseParameters'];
            
            // Check if multiple responses
            if (count($f4indexNumbers) > 1) {
                // Multiple responses expected
                if (isset($responseData[0])) {
                    // Array of responses
                    foreach ($responseData as $data) {
                        $results[] = new CheckStatusTcuResponse($data);
                    }
                } else {
                    // Single response for multiple request - create for each F4
                    foreach ($f4indexNumbers as $f4index) {
                        $data = $responseData;
                        $data['f4indexno'] = $f4index;
                        $results[] = new CheckStatusTcuResponse($data);
                    }
                }
            } else {
                // Single response
                $results[] = new CheckStatusTcuResponse($responseData);
            }
        } else {
            // Fallback: create response objects from raw data
            foreach ($f4indexNumbers as $f4index) {
                $data = $response;
                $data['f4indexno'] = $f4index;
                $results[] = new CheckStatusTcuResponse($data);
            }
        }
        
        // Return single object or array based on input
        return count($f4indexNumbers) === 1 ? $results[0] : $results;
    }
    
    /**
     * Add a new applicant to the system (3.2)
     * 
     * Usage Context: Undergraduate admission
     * Description: Add a new applicant by inserting institution id, gender, 
     * form 4 index number, form 6 index number (or AVN for diploma holders) 
     * and category, other form four index number(s) and other form six index number(s)
     * 
     * @param array $applicantData Single applicant data or array of multiple applicants
     * @return array
     */
    public function add($applicantData): array
    {
        $applicants = self::normaliseApplicantList($applicantData);
        
        // Validate all applicants
        $errors = [];
        foreach ($applicants as $index => $applicant) {
            $applicantErrors = $this->validateApplicantData($applicant, $index);
            $errors = array_merge($errors, $applicantErrors);
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Applicant validation failed", $errors);
        }
        
        // Prepare request parameters for XML generation
        $requestParameters = [];
        foreach ($applicants as $applicant) {
            $requestParameters[] = $this->prepareApplicantRequestData($applicant);
        }
        
        return $this->client->makeRequest('/applicants/add', $requestParameters);
    }
    
    /**
     * Validate individual applicant data
     */
    private function validateApplicantData(array $applicant, int $index = 0): array
    {
        $errors = [];
        
        // Required fields
        $requiredFields = ['f4indexno', 'f6indexno', 'Gender', 'Category'];
        
        foreach ($requiredFields as $field) {
            if (empty($applicant[$field])) {
                $errors[] = "Missing required field '$field' for applicant at index $index";
            }
        }
        
        // Validate F4 index number
        if (!empty($applicant['f4indexno']) && !ValidationHelper::validateF4IndexNo($applicant['f4indexno'])) {
            $errors[] = "Invalid F4 index number format for applicant at index $index: {$applicant['f4indexno']}";
        }
        
        // Validate F6 index number
        if (!empty($applicant['f6indexno']) && !ValidationHelper::validateF6IndexNo($applicant['f6indexno'])) {
            $errors[] = "Invalid F6 index number format for applicant at index $index: {$applicant['f6indexno']}";
        }
        
        // Validate Gender
        if (!empty($applicant['Gender']) && !in_array($applicant['Gender'], ['M', 'F'])) {
            $errors[] = "Invalid Gender for applicant at index $index. Must be 'M' or 'F'";
        }
        
        // Validate Category
        if (!empty($applicant['Category']) && !in_array($applicant['Category'], ['A', 'B', 'C', 'D', 'F', 'R'])) {
            $errors[] = "Invalid Category for applicant at index $index. Must be one of 'A', 'B', 'C', 'D', 'F', 'R'";
        }
        
        // Validate Other F4 index numbers if provided
        if (!empty($applicant['Otherf4indexno'])) {
            $otherF4Numbers = array_map('trim', explode(',', $applicant['Otherf4indexno']));
            foreach ($otherF4Numbers as $otherF4) {
                if (!ValidationHelper::validateF4IndexNo($otherF4)) {
                    $errors[] = "Invalid Other F4 index number format for applicant at index $index: $otherF4";
                }
            }
        }
        
        // Validate Other F6 index numbers if provided
        if (!empty($applicant['Otherf6indexno'])) {
            $otherF6Numbers = array_map('trim', explode(',', $applicant['Otherf6indexno']));
            foreach ($otherF6Numbers as $otherF6) {
                if (!ValidationHelper::validateF6IndexNo($otherF6)) {
                    $errors[] = "Invalid Other F6 index number format for applicant at index $index: $otherF6";
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Prepare applicant data for XML request
     */
    private function prepareApplicantRequestData(array $applicant): array
    {
        $requestData = [
            'f4indexno' => $applicant['f4indexno'],
            'f6indexno' => $applicant['f6indexno'],
            'Gender' => $applicant['Gender'],
            'Category' => $applicant['Category']
        ];
        
        // Add optional fields if provided
        if (!empty($applicant['Otherf4indexno'])) {
            $requestData['Otherf4indexno'] = $applicant['Otherf4indexno'];
        }
        
        if (!empty($applicant['Otherf6indexno'])) {
            $requestData['Otherf6indexno'] = $applicant['Otherf6indexno'];
        }
        
        return $requestData;
    }
    
    /**
     * Submit applicant programme choices (3.3)
     * 
     * Usage Context: Undergraduate admission
     * Description: After selection for admission has been done, submit the list 
     * of applicants with their choices and other contact details to TCU
     * 
     * @param array $applicantData Single applicant data or array of multiple applicants
     * @return array
     */
    public function submitProgrammeChoices($applicantData): array
    {
        $applicants = self::normaliseApplicantList($applicantData);
        
        // Validate all applicants
        $errors = [];
        foreach ($applicants as $index => $applicant) {
            $applicantErrors = $this->validateProgrammeSubmissionData($applicant, $index);
            $errors = array_merge($errors, $applicantErrors);
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Programme submission validation failed", $errors);
        }
        
        // Prepare request parameters for XML generation
        $requestParameters = [];
        foreach ($applicants as $applicant) {
            $requestParameters[] = $this->prepareProgrammeSubmissionData($applicant);
        }
        
        return $this->client->makeRequest('/applicants/submitProgramme', $requestParameters);
    }
    
    /**
     * Resubmit applicant programme choices (3.6)
     * 
     * Usage Context: Undergraduate admission
     * Description: Resubmit applicant programme choices and contact details 
     * when updates or corrections are needed after initial submission
     * 
     * @param array $applicantData Single applicant data or array of multiple applicants
     * @return array
     */
    public function resubmit($applicantData): array
    {
        $applicants = self::normaliseApplicantList($applicantData);
        
        // Validate all applicants using the same validation as submitProgrammeChoices
        $errors = [];
        foreach ($applicants as $index => $applicant) {
            $applicantErrors = $this->validateProgrammeSubmissionData($applicant, $index);
            $errors = array_merge($errors, $applicantErrors);
        }
        
        if (!empty($errors)) {
            throw new ValidationException("Programme resubmission validation failed", $errors);
        }
        
        // Prepare request parameters for XML generation. Spec 3.6 spells the
        // first name field `Firstname`, where 3.3 uses `firstname`.
        $requestParameters = [];
        foreach ($applicants as $applicant) {
            $requestParameters[] = $this->prepareProgrammeSubmissionData($applicant, 'Firstname');
        }

        return $this->client->makeRequest('/applicants/resubmit', $requestParameters);
    }

    /**
     * Submit a SELECTED (admitted) applicant's programme choices (3.3).
     *
     * The applicant has been admitted to a programme, so <ProgrammeAdmitted>
     * carries that programme code. Posted to /applicants/submitProgramme.
     *
     * @param array $applicantData Single applicant. Requires ProgrammeAdmitted;
     *                             Category is derived from CertType when supplied.
     * @return array
     */
    public function submitSelectedApplicant(array $applicantData): array
    {
        return $this->submitApplicantSelection(
            $applicantData,
            selected: true,
            endpoint: '/applicants/submitProgramme',
            defaultAdmissionStatus: 'provisional admission',
            defaultReason: 'Qualified',
        );
    }

    /**
     * Submit a NOT-SELECTED applicant (3.3).
     *
     * The applicant applied but was not admitted, so <ProgrammeAdmitted> is sent
     * EMPTY — this is how TCU distinguishes a not-selected applicant. When no
     * SelectedProgrammes is supplied it defaults to "NOT-PROVIDED". Posted to
     * /applicants/submitProgramme.
     *
     * @param array $applicantData Single applicant. Any ProgrammeAdmitted is ignored.
     * @return array
     */
    public function submitNotSelectedApplicant(array $applicantData): array
    {
        return $this->submitApplicantSelection(
            $applicantData,
            selected: false,
            endpoint: '/applicants/submitProgramme',
            defaultAdmissionStatus: 'provisional',
            defaultReason: 'Eligible',
        );
    }

    /**
     * Resubmit a SELECTED (admitted) applicant (3.6).
     *
     * Same payload as submitSelectedApplicant() but posted to /applicants/resubmit
     * for corrections after the initial selection submission.
     *
     * @param array $applicantData Single applicant. Requires ProgrammeAdmitted.
     * @return array
     */
    public function resubmitSelectedApplicant(array $applicantData): array
    {
        return $this->submitApplicantSelection(
            $applicantData,
            selected: true,
            endpoint: '/applicants/resubmit',
            defaultAdmissionStatus: 'provisional',
            defaultReason: 'Eligible',
        );
    }

    /**
     * Map a certificate/entry type to the TCU applicant Category code.
     *
     * avn -> D (diploma), acsee / acsee-equiv -> A (A-level), rpl -> R,
     * open -> F (foundation), bachelor -> B. Unknown types default to D.
     */
    public static function categoryForCertType(string $certType): string
    {
        return match (strtolower(trim($certType))) {
            'acsee', 'acsee-equiv' => 'A',
            'bachelor' => 'B',
            'rpl' => 'R',
            'open' => 'F',
            default => 'D',
        };
    }

    /**
     * Shared engine for selected / not-selected / resubmit-selected submissions.
     *
     * @param array $applicant
     * @return array
     */
    private function submitApplicantSelection(
        array $applicant,
        bool $selected,
        string $endpoint,
        string $defaultAdmissionStatus,
        string $defaultReason,
    ): array {
        // Derive Category from CertType when the caller supplies one.
        if (empty($applicant['Category']) && ! empty($applicant['CertType'])) {
            $applicant['Category'] = self::categoryForCertType($applicant['CertType']);
        }

        if ($selected) {
            if (empty($applicant['ProgrammeAdmitted'])) {
                throw new ValidationException(
                    "ProgrammeAdmitted is required when submitting a selected applicant"
                );
            }
        } else {
            // Not selected: no admitted programme, and courses may be unknown.
            $applicant['ProgrammeAdmitted'] = '';
            if (empty($applicant['SelectedProgrammes'])) {
                $applicant['SelectedProgrammes'] = 'NOT-PROVIDED';
            }
        }

        $applicant['AdmissionStatus'] = $applicant['AdmissionStatus'] ?? $defaultAdmissionStatus;
        $applicant['Reason'] = $applicant['Reason'] ?? $defaultReason;

        $errors = $this->validateSelectionSubmissionData($applicant);
        if (!empty($errors)) {
            throw new ValidationException("Applicant selection validation failed", $errors);
        }

        return $this->client->makeRequest(
            $endpoint,
            [$this->prepareSelectionSubmissionData($applicant, $selected)]
        );
    }

    /**
     * Validate a selection submission. Unlike programme-choice validation this
     * does not require a well-formed SelectedProgrammes list, because a
     * not-selected applicant may have none.
     *
     * @return string[]
     */
    private function validateSelectionSubmissionData(array $applicant): array
    {
        $errors = [];

        foreach (['f4indexno', 'f6indexno', 'Gender', 'Category'] as $field) {
            if (empty($applicant[$field])) {
                $errors[] = "Missing required field '$field'";
            }
        }

        if (!empty($applicant['f4indexno']) && !ValidationHelper::validateF4IndexNo($applicant['f4indexno'])) {
            $errors[] = "Invalid F4 index number format: {$applicant['f4indexno']}";
        }

        if (!empty($applicant['Gender']) && !in_array($applicant['Gender'], ['M', 'F'])) {
            $errors[] = "Invalid Gender. Must be 'M' or 'F'";
        }

        if (!empty($applicant['Category']) && !in_array($applicant['Category'], ['A', 'B', 'C', 'D', 'F', 'R'])) {
            $errors[] = "Invalid Category. Must be one of 'A', 'B', 'C', 'D', 'F', 'R'";
        }

        return $errors;
    }

    /**
     * Build the RequestParameters for a selection submission. ProgrammeAdmitted
     * is ALWAYS present — an empty string denotes a not-selected applicant.
     *
     * @return array
     */
    private function prepareSelectionSubmissionData(array $applicant, bool $selected): array
    {
        $requestData = [
            'firstname' => self::firstNameOf($applicant),
            'f4indexno' => $applicant['f4indexno'],
            'f6indexno' => $applicant['f6indexno'],
            'Gender' => $applicant['Gender'],
            'SelectedProgrammes' => $applicant['SelectedProgrammes'] ?? '',
            'Category' => $applicant['Category'],
            'AdmissionStatus' => $applicant['AdmissionStatus'],
            'ProgrammeAdmitted' => $selected ? (string) ($applicant['ProgrammeAdmitted'] ?? '') : '',
            'Reason' => $applicant['Reason'],
        ];

        $optionalFields = [
            'MobileNumber', 'OtherMobileNumber', 'EmailAddress',
            'Nationality', 'Impairment', 'DateOfBirth', 'NationalIdNumber',
            'Otherf4indexno', 'Otherf6indexno',
        ];

        foreach ($optionalFields as $field) {
            if (!empty($applicant[$field])) {
                $requestData[$field] = $applicant[$field];
            }
        }

        return $requestData;
    }

    /**
     * Validate programme submission data
     */
    private function validateProgrammeSubmissionData(array $applicant, int $index = 0): array
    {
        $errors = [];
        
        // Required fields
        $requiredFields = ['f4indexno', 'f6indexno', 'Gender', 'SelectedProgrammes', 'Category'];
        
        foreach ($requiredFields as $field) {
            if (empty($applicant[$field])) {
                $errors[] = "Missing required field '$field' for applicant at index $index";
            }
        }
        
        // Validate F4 index number
        if (!empty($applicant['f4indexno']) && !ValidationHelper::validateF4IndexNo($applicant['f4indexno'])) {
            $errors[] = "Invalid F4 index number format for applicant at index $index: {$applicant['f4indexno']}";
        }
        
        // Validate F6 index number
        if (!empty($applicant['f6indexno']) && !ValidationHelper::validateF6IndexNo($applicant['f6indexno'])) {
            $errors[] = "Invalid F6 index number format for applicant at index $index: {$applicant['f6indexno']}";
        }
        
        // Validate Gender
        if (!empty($applicant['Gender']) && !in_array($applicant['Gender'], ['M', 'F'])) {
            $errors[] = "Invalid Gender for applicant at index $index. Must be 'M' or 'F'";
        }
        
        // Validate Category
        if (!empty($applicant['Category']) && !in_array($applicant['Category'], ['A', 'B', 'C', 'D', 'F', 'R'])) {
            $errors[] = "Invalid Category for applicant at index $index. Must be one of 'A', 'B', 'C', 'D', 'F', 'R'";
        }
        
        // Validate SelectedProgrammes (comma-separated programme codes).
        // Alphanumeric only: the spec imposes no shape, and institutions use
        // codes such as UDZ001 or PMS0012 that a fixed two-letters-three-digits
        // rule would have rejected here before anything reached TCU.
        if (!empty($applicant['SelectedProgrammes'])) {
            $programmes = array_map('trim', explode(',', $applicant['SelectedProgrammes']));
            foreach ($programmes as $programme) {
                if (!ValidationHelper::validateProgrammeCode($programme)) {
                    $errors[] = "Invalid programme code format for applicant at index $index: $programme (must be alphanumeric)";
                }
            }
        }
        
        // Validate MobileNumber if provided
        if (!empty($applicant['MobileNumber']) && !preg_match('/^[0-9]{10}$/', $applicant['MobileNumber'])) {
            $errors[] = "Invalid mobile number format for applicant at index $index (expected 10 digits)";
        }
        
        // Validate OtherMobileNumber if provided
        if (!empty($applicant['OtherMobileNumber']) && !preg_match('/^[0-9]{10}$/', $applicant['OtherMobileNumber'])) {
            $errors[] = "Invalid other mobile number format for applicant at index $index (expected 10 digits)";
        }
        
        // Validate EmailAddress if provided
        if (!empty($applicant['EmailAddress']) && !filter_var($applicant['EmailAddress'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address format for applicant at index $index";
        }
        
        // Validate DateOfBirth if provided
        if (!empty($applicant['DateOfBirth']) && !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $applicant['DateOfBirth'])) {
            $errors[] = "Invalid date of birth format for applicant at index $index (expected YYYY-MM-DD)";
        }
        
        // Validate NationalIdNumber if provided
        if (!empty($applicant['NationalIdNumber']) && !preg_match('/^[0-9]{8}-[0-9]{5}-[0-9]{5}-[0-9]{2}$/', $applicant['NationalIdNumber'])) {
            $errors[] = "Invalid national ID number format for applicant at index $index (expected XXXXXXXX-XXXXX-XXXXX-XX)";
        }
        
        // Validate Other F4 index numbers if provided
        if (!empty($applicant['Otherf4indexno'])) {
            $otherF4Numbers = array_map('trim', explode(',', $applicant['Otherf4indexno']));
            foreach ($otherF4Numbers as $otherF4) {
                if (!ValidationHelper::validateF4IndexNo($otherF4)) {
                    $errors[] = "Invalid Other F4 index number format for applicant at index $index: $otherF4";
                }
            }
        }
        
        // Validate Other F6 index numbers if provided
        if (!empty($applicant['Otherf6indexno'])) {
            $otherF6Numbers = array_map('trim', explode(',', $applicant['Otherf6indexno']));
            foreach ($otherF6Numbers as $otherF6) {
                if (!ValidationHelper::validateF6IndexNo($otherF6)) {
                    $errors[] = "Invalid Other F6 index number format for applicant at index $index: $otherF6";
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Prepare programme submission data for XML request
     */
    private function prepareProgrammeSubmissionData(array $applicant, string $firstNameKey = 'firstname'): array
    {
        $requestData = [
            $firstNameKey => self::firstNameOf($applicant),
            'f4indexno' => $applicant['f4indexno'],
            'f6indexno' => $applicant['f6indexno'],
            'Gender' => $applicant['Gender'],
            'SelectedProgrammes' => $applicant['SelectedProgrammes'],
            'Category' => $applicant['Category']
        ];

        // Add optional fields if provided
        $optionalFields = [
            'MobileNumber', 'OtherMobileNumber', 'EmailAddress', 'AdmissionStatus',
            'ProgrammeAdmitted', 'Reason', 'Nationality', 'Impairment', 'DateOfBirth',
            'NationalIdNumber', 'Otherf4indexno', 'Otherf6indexno'
        ];

        foreach ($optionalFields as $field) {
            if (!empty($applicant[$field])) {
                $requestData[$field] = $applicant[$field];
            }
        }

        return $requestData;
    }

    /**
     * Read the applicant's first name whichever way the caller spelled it.
     *
     * The specification is inconsistent — 3.3 calls the field `firstname`,
     * 3.6 calls it `Firstname`, and 3.2 `FirstName` — and both payload builders
     * used to omit it altogether, so the name was silently dropped from every
     * programme submission even though the spec marks it mandatory.
     *
     * @param  array<string, mixed>  $applicant
     */
    private static function firstNameOf(array $applicant): string
    {
        foreach ($applicant as $key => $value) {
            if (strtolower((string) $key) === 'firstname') {
                return (string) $value;
            }
        }

        return '';
    }
    
    /**
     * Resubmit applicant details (3.6)
     * 
     * Usage Context: Undergraduate admission
     * Description: Update TCU on applicant details that might be different from the initial submission
     * 
     * @param array $applicantData Updated applicant data
     * @return array
     */
    public function resubmitApplicantDetails(array $applicantData): array
    {
        return $this->resubmit($applicantData);
    }
    

    /**
     * Get admitted applicants (3.8)
     *
     * Usage Context: Undergraduate admission
     * Description: Download a list of applicants with their admission status
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getAdmitted(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/admission/getAdmitted', $programmeCode);
    }

    /**
     * Get applicants' admission status (3.10)
     *
     * Usage Context: Undergraduate admission
     * Description: Download a list of applicants with their Undergraduate admission status
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getStatus', $programmeCode);
    }

    /**
     * Get a list of confirmed applicants (3.11)
     *
     * Usage Context: Undergraduate admission
     * Description: Get a list of confirmed applicants who had multiple admissions
     * and their confirmation status per programme
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getConfirmed(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getConfirmed', $programmeCode);
    }

    /**
     * Get applicants' verification status (3.16)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getVerificationStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getApplicantVerificationStatus', $programmeCode);
    }

    /**
     * Submit enrolled/registered students for undergraduate programmes (3.17)
     *
     * @param list<array<string, mixed>> $students Array of enrolled students
     * @return array
     */
    public function submitEnrolledStudents(array $students): array
    {
        return $this->postRecords('/applicants/submitEnrolledStudents', $students);
    }

    /**
     * Submit enrolled/registered students for postgraduate programmes (3.32)
     *
     * Usage Context: Postgraduate admission
     * Description: Submit the list of enrolled/registered postgraduate students to TCU
     *
     * @param list<array<string, mixed>> $students Array of enrolled postgraduate students
     * @return array
     */
    public function submitEnrolledPostgraduateStudents(array $students): array
    {
        return $this->postRecords('/applicants/submitEnrolledPostgraduateStudents', $students);
    }

    /**
     * Submit graduates (3.18)
     *
     * @param list<array<string, mixed>> $graduates Array of graduate data
     * @return array
     */
    public function submitGraduates(array $graduates): array
    {
        return $this->postRecords('/applicants/submitGraduates', $graduates);
    }

    /**
     * Submit institution staff (3.19)
     *
     * @param list<array<string, mixed>> $staff Array of staff data
     * @return array
     */
    public function submitInstitutionStaff(array $staff): array
    {
        return $this->postRecords('/applicants/submitInstitutionStaff', $staff);
    }

    /**
     * Get verification status for internally transferred students (3.20)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getInternalTransferStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getInternalTransferStatus', $programmeCode);
    }

    /**
     * Get verification status for inter-institutional transferred students (3.21)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getInterInstitutionalTransferStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getInterInstitutionalTransferStatus', $programmeCode);
    }

    /**
     * Submit students' dropouts (3.23)
     *
     * @param list<array<string, mixed>> $dropouts Array of dropout data
     * @return array
     */
    public function submitDropouts(array $dropouts): array
    {
        return $this->postRecords('/applicants/submitStudentsDropOuts', $dropouts);
    }

    /**
     * Submit students who postponed studies (3.24)
     *
     * @param list<array<string, mixed>> $postponedStudents Array of postponed students data
     * @return array
     */
    public function submitPostponedStudents(array $postponedStudents): array
    {
        return $this->postRecords('/applicants/submitPostponedStudents', $postponedStudents);
    }

    /**
     * Submit admitted students into non-degree programmes (3.25)
     *
     * @param list<array<string, mixed>> $students Array of non-degree students
     * @return array
     */
    public function submitAdmittedNonDegree(array $students): array
    {
        return $this->postRecords('/applicants/submitAdmittedNonDegree', $students);
    }

    /**
     * Get verification status for non-degree admitted students (3.26)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getNonDegreeAdmittedStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getNonDegreeAdmittedStatus', $programmeCode);
    }

    /**
     * Submit applicants who applied for postgraduate programmes (3.27)
     *
     * @param list<array<string, mixed>> $applicants Array of postgraduate applicants
     * @return array
     */
    public function submitPostgraduateApplicants(array $applicants): array
    {
        return $this->postRecords('/applicants/submitPostgraduateApplicants', $applicants);
    }

    /**
     * Submit admitted students into postgraduate programmes (3.28)
     *
     * @param list<array<string, mixed>> $students Array of postgraduate students
     * @return array
     */
    public function submitAdmittedPostgraduate(array $students): array
    {
        return $this->postRecords('/applicants/submitAdmittedPostgraduate', $students);
    }

    /**
     * Get verification status for postgraduate admitted students (3.29)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getPostgraduateAdmittedStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getPostgraduateAdmittedStatus', $programmeCode);
    }

    /**
     * Submit students transferred between postgraduate programmes (3.30)
     *
     * Usage Context: Postgraduate admission
     * Description: Submit the list of students who transferred from one
     * postgraduate programme to another. CurrentProgrammeCode is the programme
     * being transferred to; PreviousProgrammeCode is the one previously
     * admitted to. Both are optional per the spec, but sending neither leaves
     * TCU unable to record the move — supply them whenever they are known.
     *
     * Added in spec v4.6 (July 2026).
     *
     * @param list<array<string, mixed>> $students Array of transferred postgraduate students
     * @return array
     */
    public function submitPostgraduateTransfers(array $students): array
    {
        return $this->postRecords('/applicants/submitPostgraduateTransfers', $students);
    }

    /**
     * Get verification status for transferred postgraduate students (3.31)
     *
     * Usage Context: Postgraduate admission
     * Description: Download TCU's verification verdict for students previously
     * submitted through submitPostgraduateTransfers(). Responses carry
     * VerificationStatus and VerificationStatusCode per f4indexno.
     *
     * Added in spec v4.6 (July 2026).
     *
     * @param string $programmeCode Programme code per the TCU Postgraduate Guide Book
     * @return array
     */
    public function getPostgraduateTransferStatus(string $programmeCode): array
    {
        return $this->getByProgrammeCode('/applicants/getPostgraduateTransferStatus', $programmeCode);
    }

    /**
     * Submit foreign applicants for bachelor's degree programmes (3.33)
     *
     * @param list<array<string, mixed>> $applicants Array of foreign applicants
     * @return array
     */
    public function submitForeignApplicants(array $applicants): array
    {
        return $this->postRecords('/applicants/submitForeignApplicants', $applicants);
    }

    /**
     * Submit admitted foreigners into bachelor's degree programmes, Direct Entry (3.34)
     *
     * @param list<array<string, mixed>> $students Array of foreign students
     * @return array
     */
    public function submitForeignAdmittedDirect(array $students): array
    {
        return $this->postRecords('/applicants/submitForeignAdmittedDirect', $students);
    }

    /**
     * Submit admitted foreigners into bachelor's degree programmes, Equivalent Entry (3.35)
     *
     * @param list<array<string, mixed>> $students Array of foreign students
     * @return array
     */
    public function submitForeignAdmittedEquivalent(array $students): array
    {
        return $this->postRecords('/applicants/submitForeignAdmittedEquivalent', $students);
    }

    /**
     * Shared implementation for the "download by programme" endpoints.
     *
     * Every one of them takes exactly one mandatory <ProgrammeCode> parameter.
     * Note the element name is PascalCase per the spec — earlier revisions sent
     * `<programme_code>`, which TCU does not recognise, alongside a bogus
     * `<operation>` element that appears nowhere in the specification.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException when the programme code is malformed
     */
    private function getByProgrammeCode(string $endpoint, string $programmeCode): array
    {
        if (!ValidationHelper::validateProgrammeCode($programmeCode)) {
            throw new ValidationException("Invalid programme code format", [
                "Invalid programme code '{$programmeCode}'",
            ]);
        }

        return $this->postRecord($endpoint, ['ProgrammeCode' => $programmeCode]);
    }
}
