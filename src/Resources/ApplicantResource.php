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
     * PREFER submitSelectedApplicants() / submitNotSelectedApplicants(). This
     * method transmits whatever `ProgrammeAdmitted` the caller supplied, and TCU
     * reads an EMPTY one as "this applicant was not selected" — so an admitted
     * applicant whose payload is missing the field is reported to TCU as REFUSED,
     * silently and unrecoverably. The two named methods each know which outcome
     * they are asserting: one refuses a payload with no admitted programme, the
     * other clears the field on purpose.
     *
     * All applicants in one call must share an admitted programme; the element is
     * hoisted to <Request> level where it scopes every block.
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
        
        // Same wire shape as submitSelectedApplicants(): the documented element
        // sequence, every element present, and ProgrammeAdmitted hoisted to
        // <Request> level where TCU expects it.
        $requestParameters = [];
        foreach ($applicants as $applicant) {
            $requestParameters[] = $this->selectionRequestBlock($applicant);
        }

        return $this->client->makeRequest(
            '/applicants/submitProgramme',
            $requestParameters,
            'POST',
            ['ProgrammeAdmitted' => self::sharedProgrammeAdmitted($applicants, true)]
        );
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
        
        // Spec 3.6 spells the first name field `Firstname` and drops
        // <NationalIdNumber>; everything else matches the 3.3 template.
        $requestParameters = [];
        foreach ($applicants as $applicant) {
            $requestParameters[] = $this->selectionRequestBlock($applicant, 'Firstname', false);
        }

        return $this->client->makeRequest(
            '/applicants/resubmit',
            $requestParameters,
            'POST',
            ['ProgrammeAdmitted' => self::sharedProgrammeAdmitted($applicants, true)]
        );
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
        return $this->submitSelectedApplicants([$applicantData]);
    }

    /**
     * Submit a GROUP of selected applicants sharing one admitted programme (3.3).
     *
     * This is the shape spec 3.3's own example request uses: one
     * <ProgrammeAdmitted>, then a <RequestParameters> block per applicant under
     * it. Callers group their cohort by admitted programme and chunk each group
     * to {@see self::MAX_SELECTION_APPLICANTS_PER_REQUEST}.
     *
     * `Reason` defaults to the specification sample's own literal, 'eligible' —
     * NOT 'Qualified', which appears nowhere in TCU's documentation and was this
     * library's invention.
     *
     * @param  list<array<string, mixed>>  $applicants  all with the same ProgrammeAdmitted
     * @return array
     */
    public function submitSelectedApplicants(array $applicants): array
    {
        return $this->submitApplicantSelection(
            $applicants,
            selected: true,
            endpoint: '/applicants/submitProgramme',
            defaultAdmissionStatus: 'provisional admission',
            defaultReason: 'eligible',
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
        return $this->submitNotSelectedApplicants([$applicantData]);
    }

    /**
     * Submit a GROUP of not-selected applicants (3.3).
     *
     * They share an EMPTY <ProgrammeAdmitted>, which is how TCU reads a refusal,
     * so the whole refused cohort groups into one request — chunked to
     * {@see self::MAX_SELECTION_APPLICANTS_PER_REQUEST}.
     *
     * The defaults changed: this used to send AdmissionStatus 'provisional' and
     * Reason 'Eligible', i.e. it told TCU a refused applicant held a provisional
     * admission and met the entry criteria. Spec 3.3 documents Reason as "Reason
     * for not being admitted". 'Not Admitted' is the value the OSIM
     * implementation has been sending live (200/208 from TCU); callers holding a
     * real explanation should pass their own Reason.
     *
     * @param  list<array<string, mixed>>  $applicants
     * @return array
     */
    public function submitNotSelectedApplicants(array $applicants): array
    {
        return $this->submitApplicantSelection(
            $applicants,
            selected: false,
            endpoint: '/applicants/submitProgramme',
            defaultAdmissionStatus: 'Not Admitted',
            defaultReason: 'not eligible',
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
        return $this->resubmitSelectedApplicants([$applicantData]);
    }

    /**
     * Resubmit a GROUP of selected applicants sharing one admitted programme (3.6).
     *
     * Same template as 3.3 minus <NationalIdNumber>, and the first name element
     * is spelled `Firstname`. NOT probe-verified: TCU answered
     * `227 Operation not allowed at the moment` for every shape of
     * /applicants/resubmit on 2026-08-21 (window closed).
     *
     * @param  list<array<string, mixed>>  $applicants  all with the same ProgrammeAdmitted
     * @return array
     */
    public function resubmitSelectedApplicants(array $applicants): array
    {
        return $this->submitApplicantSelection(
            $applicants,
            selected: true,
            endpoint: '/applicants/resubmit',
            defaultAdmissionStatus: 'provisional admission',
            defaultReason: 'eligible',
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
        array $applicants,
        bool $selected,
        string $endpoint,
        string $defaultAdmissionStatus,
        string $defaultReason,
    ): array {
        $applicants = self::normaliseApplicantList($applicants);

        if ($applicants === []) {
            throw new ValidationException('A selection submission needs at least one applicant');
        }

        if (count($applicants) > self::MAX_SELECTION_APPLICANTS_PER_REQUEST) {
            throw new ValidationException(sprintf(
                'A selection request carries at most %d applicants; got %d. '
                . 'Larger requests are silently truncated by TCU.',
                self::MAX_SELECTION_APPLICANTS_PER_REQUEST,
                count($applicants)
            ));
        }

        $errors = [];
        $blocks = [];

        foreach ($applicants as $index => $applicant) {
            $applicant = $this->normaliseSelectionApplicant(
                $applicant,
                $selected,
                $defaultAdmissionStatus,
                $defaultReason
            );

            foreach ($this->validateSelectionSubmissionData($applicant) as $error) {
                $errors[] = count($applicants) > 1 ? "applicant #{$index}: {$error}" : $error;
            }

            $applicants[$index] = $applicant;
            $blocks[] = $this->selectionRequestBlock(
                $applicant,
                $endpoint === '/applicants/resubmit' ? 'Firstname' : 'firstname',
                $endpoint !== '/applicants/resubmit'
            );
        }

        if (!empty($errors)) {
            throw new ValidationException("Applicant selection validation failed", $errors);
        }

        // ProgrammeAdmitted scopes the whole request, so it is hoisted to
        // <Request> level and every block below it belongs to that programme. An
        // empty value is how TCU reads "not selected", and the element is sent
        // either way — omitting it is a 205.
        return $this->client->makeRequest(
            $endpoint,
            $blocks,
            'POST',
            ['ProgrammeAdmitted' => self::sharedProgrammeAdmitted($applicants, $selected)]
        );
    }

    /**
     * Apply the defaults and derivations a selection submission implies, so
     * validation and the outgoing block see the same record.
     *
     * @param  array<string, mixed>  $applicant
     * @return array<string, mixed>
     */
    private function normaliseSelectionApplicant(
        array $applicant,
        bool $selected,
        string $defaultAdmissionStatus = '',
        string $defaultReason = ''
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

        return $applicant;
    }

    /**
     * Whatever would stop ONE applicant being accepted in a selection request,
     * under exactly the rules submitSelectedApplicants() applies.
     *
     * A group is validated as a unit and refused as a unit, so a caller batching
     * a cohort uses this to drop the records TCU would reject BEFORE they cost
     * the rest of the group its request. Returns [] when the applicant is
     * sendable.
     *
     * @param  array<string, mixed>  $applicant
     * @return list<string>
     */
    public function selectionValidationErrors(array $applicant, bool $selected): array
    {
        try {
            $applicant = $this->normaliseSelectionApplicant($applicant, $selected);
        } catch (ValidationException $e) {
            return $e->getErrors() ?: [$e->getMessage()];
        }

        return array_values($this->validateSelectionSubmissionData($applicant));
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
     * The element sequence inside one <RequestParameters> block on spec 3.3
     * `/applicants/submitProgramme`, taken from the specification's own example
     * request (v4.6, July 2026, section 3.3) rather than from its payload table —
     * the two disagree on where NationalIdNumber sits, and a live probe against
     * api.tcu.go.tz on 2026-08-21 showed TCU follows its example.
     *
     * ProgrammeAdmitted is deliberately absent: it is a <Request>-level sibling,
     * not a member of this block. {@see self::selectionRequestBlock()}
     *
     * Spec 3.6 `/applicants/resubmit` uses this same sequence minus
     * NationalIdNumber, and spells the first element `Firstname`.
     */
    private const SELECTION_ELEMENT_ORDER = [
        'firstname', 'f4indexno', 'f6indexno', 'Gender', 'SelectedProgrammes',
        'MobileNumber', 'OtherMobileNumber', 'EmailAddress', 'Category',
        'AdmissionStatus', 'Reason', 'Nationality', 'Impairment', 'DateOfBirth',
        'NationalIdNumber', 'Otherf4indexno', 'Otherf6indexno',
    ];

    /**
     * How many applicants TCU handles reliably in ONE selection request.
     *
     * Not a documented limit. Larger requests are reported to truncate silently —
     * some applicants in the document simply do not land — and to fail the whole
     * batch, so the ceiling is deliberately conservative. The plural submit
     * methods refuse to exceed it rather than letting a caller discover the
     * truncation from TCU's records months later.
     */
    public const MAX_SELECTION_APPLICANTS_PER_REQUEST = 10;

    /**
     * Build ONE <RequestParameters> block for a selection submission.
     *
     * EVERY element in the sequence is emitted, in order, even when this
     * institution holds no value for it. That is not defensive style: TCU
     * validates 3.3 against a fixed template, and a missing element earns
     * `205 Invalid XML Request` exactly as an out-of-order one does. The previous
     * implementation appended the contact fields after Category/AdmissionStatus/
     * ProgrammeAdmitted/Reason and dropped any that were empty, so it could
     * produce neither the documented order nor the documented element set.
     *
     * ProgrammeAdmitted is NOT built here. It scopes the whole request as a
     * sibling of these blocks, so nesting it inside one is a 205 — see
     * {@see TCUAPIClient::generateXMLRequest()}.
     *
     * @param  array<string, mixed>  $applicant
     * @return array<string, string>
     */
    private function selectionRequestBlock(
        array $applicant,
        string $firstNameKey = 'firstname',
        bool $withNationalId = true
    ): array {
        $block = [];

        foreach (self::SELECTION_ELEMENT_ORDER as $element) {
            if ($element === 'NationalIdNumber' && !$withNationalId) {
                continue;
            }

            $key = $element === 'firstname' ? $firstNameKey : $element;

            $block[$key] = $element === 'firstname'
                ? self::firstNameOf($applicant)
                : (string) ($applicant[$element] ?? '');
        }

        return $block;
    }

    /**
     * The single ProgrammeAdmitted a group of applicants shares.
     *
     * A selection request carries one admitted programme and every applicant
     * under it, so a group whose members disagree is not one request. Refused
     * here rather than silently posting them all under whichever code happened to
     * come first — that would tell TCU an applicant was admitted to a programme
     * they never applied to, and admission submissions cannot be withdrawn.
     *
     * @param  list<array<string, mixed>>  $applicants
     */
    private static function sharedProgrammeAdmitted(array $applicants, bool $selected): string
    {
        if (!$selected) {
            return '';
        }

        $codes = [];

        foreach ($applicants as $applicant) {
            $codes[] = trim((string) ($applicant['ProgrammeAdmitted'] ?? ''));
        }

        $codes = array_values(array_unique($codes));

        if (count($codes) > 1) {
            throw new ValidationException(
                'A selection request carries ONE admitted programme; got: ' . implode(', ', $codes),
                $codes
            );
        }

        return $codes[0] ?? '';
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
