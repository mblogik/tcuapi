<?php

/**
 * TCU API Client - Transfer Resource
 * 
 * Resource class for handling transfer-related API operations in the TCU system.
 * Provides methods for internal transfers, inter-institutional transfers,
 * and transfer status management operations.
 * 
 * @package    MBLogik\TCUAPIClient\Resources
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Resource class for transfer operations and status management
 */

namespace MBLogik\TCUAPIClient\Resources;

use MBLogik\TCUAPIClient\Utils\ValidationHelper;
use MBLogik\TCUAPIClient\Exceptions\ValidationException;

class TransferResource extends BaseResource
{
    /**
     * Submit internal transfers (3.14)
     * 
     * Usage Context: Undergraduate admission
     * Description: An applicant who has been admitted but wishes to transfer 
     * to another programme within the same institution
     * 
     * @param array $transferData Array of transfer data
     * @return array
     */
    public function submitInternalTransfers(array $transferData): array
    {
        // Mandatory-field checking is driven by EndpointSpec inside postRecords(),
        // so it stays in step with the published specification.
        return $this->postRecords('/admission/submitInternalTransfers', $transferData);
    }
    
    /**
     * Submit inter-institutional transfers (3.15)
     * 
     * Usage Context: Undergraduate admission
     * Description: An applicant who has been admitted and wishes to transfer 
     * to another institution
     * 
     * @param array $transferData Array of transfer data
     * @return array
     */
    public function submitInterInstitutionalTransfers(array $transferData): array
    {
        return $this->postRecords('/admission/submitInterInstitutionalTransfers', $transferData);
    }

    /**
     * Get verification status for internally transferred students (3.20)
     *
     * The status endpoints live under /applicants/, not /transfers/ — the
     * latter prefix does not exist at api.tcu.go.tz. Earlier revisions posted
     * to `/transfers/getInternalStatus`, which is a 404.
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getInternalTransferStatus(string $programmeCode): array
    {
        // Validate programme code
        if (!ValidationHelper::validateProgrammeCode($programmeCode)) {
            throw new ValidationException("Invalid programme code format");
        }

        return $this->postRecord('/applicants/getInternalTransferStatus', [
            'ProgrammeCode' => $programmeCode,
        ]);
    }

    /**
     * Get verification status for inter-institutional transferred students (3.21)
     *
     * @param string $programmeCode Programme code to filter by
     * @return array
     */
    public function getInterInstitutionalTransferStatus(string $programmeCode): array
    {
        // Validate programme code
        if (!ValidationHelper::validateProgrammeCode($programmeCode)) {
            throw new ValidationException("Invalid programme code format");
        }

        return $this->postRecord('/applicants/getInterInstitutionalTransferStatus', [
            'ProgrammeCode' => $programmeCode,
        ]);
    }
    
    /**
     * Submit a single internal transfer (3.14)
     *
     * Convenience wrapper that assembles one spec-shaped record. TCU names the
     * programmes by direction, not by source/target: CurrentProgrammeCode is
     * the programme being transferred INTO, PreviousProgrammeCode the one being
     * left. Earlier revisions sent snake_case `from_*`/`to_*` fields plus a
     * free-text `reason` and a nested `additional_data` element — none of which
     * TCU defines for this endpoint.
     *
     * @param string $f4indexno             Form four index number
     * @param string $f6indexno             Form six index number
     * @param string $firstName             Applicant's first name
     * @param string $gender                Applicant's sex
     * @param string $previousProgrammeCode Programme being transferred out of
     * @param string $currentProgrammeCode  Programme being transferred into
     * @return array
     */
    public function submitSingleInternalTransfer(
        string $f4indexno,
        string $f6indexno,
        string $firstName,
        string $gender,
        string $previousProgrammeCode,
        string $currentProgrammeCode
    ): array {
        return $this->submitInternalTransfers([
            $this->buildTransferRecord(
                $f4indexno,
                $f6indexno,
                $firstName,
                $gender,
                $previousProgrammeCode,
                $currentProgrammeCode
            ),
        ]);
    }

    /**
     * Submit a single inter-institutional transfer (3.15)
     *
     * The payload is identical to 3.14. TCU already knows which institution is
     * calling from the UsernameToken, so the spec carries no institution code
     * fields — earlier revisions invented `from_institution_code` /
     * `to_institution_code`.
     *
     * @param string $f4indexno             Form four index number
     * @param string $f6indexno             Form six index number
     * @param string $firstName             Applicant's first name
     * @param string $gender                Applicant's sex
     * @param string $previousProgrammeCode Programme being transferred out of
     * @param string $currentProgrammeCode  Programme being transferred into
     * @return array
     */
    public function submitSingleInterInstitutionalTransfer(
        string $f4indexno,
        string $f6indexno,
        string $firstName,
        string $gender,
        string $previousProgrammeCode,
        string $currentProgrammeCode
    ): array {
        return $this->submitInterInstitutionalTransfers([
            $this->buildTransferRecord(
                $f4indexno,
                $f6indexno,
                $firstName,
                $gender,
                $previousProgrammeCode,
                $currentProgrammeCode
            ),
        ]);
    }

    /**
     * Assemble and sanity-check one transfer record shared by 3.14 and 3.15.
     *
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    private function buildTransferRecord(
        string $f4indexno,
        string $f6indexno,
        string $firstName,
        string $gender,
        string $previousProgrammeCode,
        string $currentProgrammeCode
    ): array {
        $errors = [];

        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            $errors[] = 'Invalid F4 Index Number format';
        }

        if (!ValidationHelper::validateProgrammeCode($previousProgrammeCode)) {
            $errors[] = 'Invalid previous programme code format';
        }

        if (!ValidationHelper::validateProgrammeCode($currentProgrammeCode)) {
            $errors[] = 'Invalid current programme code format';
        }

        if ($previousProgrammeCode === $currentProgrammeCode) {
            $errors[] = 'Previous and current programmes cannot be the same';
        }

        if ($errors !== []) {
            throw new ValidationException('Transfer validation failed', $errors);
        }

        return [
            'FirstName' => $firstName,
            'f4indexno' => $f4indexno,
            'f6indexno' => $f6indexno,
            'Gender' => $gender,
            'CurrentProgrammeCode' => $currentProgrammeCode,
            'PreviousProgrammeCode' => $previousProgrammeCode,
        ];
    }

    /**
     * ------------------------------------------------------------------------
     * NOT PART OF THE TCU API — DO NOT USE IN NEW CODE
     * ------------------------------------------------------------------------
     *
     * `/transfers/cancel` does not exist, and neither does the notion of a
     * "transfer ID": spec v4.6 models transfers as fire-and-forget submissions
     * (3.14 / 3.15) whose outcome is read back per programme via
     * getInternalTransferStatus() (3.20) and
     * getInterInstitutionalTransferStatus() (3.21). There is no handle to
     * cancel and no cancellation endpoint. Calling this hits a 404.
     *
     * To undo a transfer, resubmit the student with the programmes reversed.
     *
     * @deprecated Fabricated endpoint; absent from spec v4.6 (July 2026).
     *
     * @param string $transferId Transfer ID to cancel
     * @param string $reason Cancellation reason
     * @return array
     */
    public function cancelTransfer(string $transferId, string $reason): array
    {
        // Validate inputs
        if (empty($transferId)) {
            throw new ValidationException("Transfer ID is required");
        }

        if (empty($reason)) {
            throw new ValidationException("Cancellation reason is required");
        }

        // Prepare request data
        $requestData = [
            'operation' => 'cancelTransfer',
            'transfer_id' => $transferId,
            'reason' => $reason
        ];

        return $this->post('/transfers/cancel', $requestData);
    }

    /**
     * ------------------------------------------------------------------------
     * NOT PART OF THE TCU API — DO NOT USE IN NEW CODE
     * ------------------------------------------------------------------------
     *
     * `/transfers/history` does not exist. TCU exposes no per-applicant
     * transfer history; the only readable transfer state is the current
     * verification verdict for a programme, via getInternalTransferStatus()
     * (3.20) or getInterInstitutionalTransferStatus() (3.21). Keep the history
     * in your own submission log.
     *
     * @deprecated Fabricated endpoint; absent from spec v4.6 (July 2026).
     *
     * @param string $f4indexno Form four index number
     * @return array
     */
    public function getTransferHistory(string $f4indexno): array
    {
        // Validate F4 index number
        if (!ValidationHelper::validateF4IndexNo($f4indexno)) {
            throw new ValidationException("Invalid F4 Index Number format");
        }

        // Prepare request data
        $requestData = [
            'operation' => 'getTransferHistory',
            'f4indexno' => $f4indexno
        ];

        return $this->post('/transfers/history', $requestData);
    }
}
