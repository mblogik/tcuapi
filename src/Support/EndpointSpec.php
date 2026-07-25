<?php

declare(strict_types=1);

/**
 * TCU API Client - Endpoint Specification Table
 *
 * Machine-readable transcription of the "API Specification Documentation for
 * Integrated Admission System v4.6 (July 2026)" — every one of the 35 web
 * service methods, its URL path, its mandatory request fields and its optional
 * request fields (spec Section 3 detail + Section 9 validation checklist).
 *
 * This exists so that a missing mandatory field fails locally with the field
 * name, instead of costing a network round-trip to be told `211 MANDATORY
 * PARAMETERS` (or `206 EMPTY FORM FOUR INDEX NUMBER`) with no indication of
 * which field was at fault.
 *
 * @package    MBLogik\TCUAPIClient\Support
 * @license    MIT
 */

namespace MBLogik\TCUAPIClient\Support;

final class EndpointSpec
{
    /**
     * Endpoints that accept many records in one call. TCU represents these as a
     * repeated <RequestParameters> block — one block per record — inside a
     * single <Request> envelope, NOT as a nested collection element.
     *
     * @var list<string>
     */
    public const BULK_ENDPOINTS = [
        '/applicants/add',
        '/applicants/submitProgramme',
        '/applicants/resubmit',
        '/applicants/submitEnrolledStudents',
        '/applicants/submitEnrolledPostgraduateStudents',
        '/applicants/submitGraduates',
        '/applicants/submitInstitutionStaff',
        '/applicants/submitStudentsDropOuts',
        '/applicants/submitPostponedStudents',
        '/applicants/submitAdmittedNonDegree',
        '/applicants/submitPostgraduateApplicants',
        '/applicants/submitAdmittedPostgraduate',
        '/applicants/submitPostgraduateTransfers',
        '/applicants/submitForeignApplicants',
        '/applicants/submitForeignAdmittedDirect',
        '/applicants/submitForeignAdmittedEquivalent',
        '/admission/submitInternalTransfers',
        '/admission/submitInterInstitutionalTransfers',
    ];

    /**
     * Per-endpoint request contract, keyed by URL path.
     *
     * Section reference is the spec's own numbering (3.1 – 3.35). `mandatory`
     * and `optional` list the endpoint-specific payload fields only; the
     * Username/SessionToken header pair is added by the client on every call
     * and is deliberately not repeated here.
     *
     * @var array<string, array{section: string, mandatory: list<string>, optional: list<string>}>
     */
    private const SPEC = [
        '/applicants/checkStatus' => [
            'section' => '3.1',
            'mandatory' => ['f4indexno'],
            'optional' => [],
        ],
        '/applicants/add' => [
            'section' => '3.2',
            'mandatory' => ['f4indexno', 'f6indexno', 'Category', 'Gender', 'FirstName'],
            'optional' => ['Otherf4indexno', 'Otherf6indexno'],
        ],
        '/applicants/submitProgramme' => [
            'section' => '3.3',
            'mandatory' => [
                'firstname', 'f4indexno', 'f6indexno', 'SelectedProgrammes', 'Gender',
                'MobileNumber', 'EmailAddress', 'Category', 'AdmissionStatus', 'Reason',
                'Nationality', 'Impairment', 'DateOfBirth',
            ],
            'optional' => [
                'OtherMobileNumber', 'ProgrammeAdmitted', 'Otherf4indexno',
                'Otherf6indexno', 'NationalIdNumber',
            ],
        ],
        '/admission/confirm' => [
            'section' => '3.4',
            'mandatory' => ['f4indexno', 'ConfirmationCode'],
            'optional' => [],
        ],
        '/admission/unconfirm' => [
            'section' => '3.5',
            'mandatory' => ['f4indexno', 'ConfirmationCode'],
            'optional' => [],
        ],
        '/applicants/resubmit' => [
            'section' => '3.6',
            'mandatory' => [
                'Firstname', 'f4indexno', 'f6indexno', 'SelectedProgrammes', 'MobileNumber',
                'EmailAddress', 'AdmissionStatus', 'ProgrammeAdmitted', 'Reason', 'Category',
                'Gender', 'Nationality', 'Impairment', 'DateOfBirth',
            ],
            'optional' => ['OtherMobileNumber', 'Otherf4indexno', 'Otherf6indexno'],
        ],
        '/dashboard/populate' => [
            'section' => '3.7',
            'mandatory' => ['ProgrammeCode', 'Males', 'Females'],
            'optional' => [],
        ],
        '/admission/getAdmitted' => [
            'section' => '3.8',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/admission/getProgrammes' => [
            'section' => '3.9',
            'mandatory' => [],
            'optional' => [],
        ],
        '/applicants/getStatus' => [
            'section' => '3.10',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/getConfirmed' => [
            'section' => '3.11',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/admission/requestConfirmationCode' => [
            'section' => '3.12',
            'mandatory' => ['f4indexno', 'MobileNumber', 'EmailAddress'],
            'optional' => [],
        ],
        '/admission/reject' => [
            'section' => '3.13',
            'mandatory' => ['f4indexno'],
            'optional' => [],
        ],
        '/admission/submitInternalTransfers' => [
            'section' => '3.14',
            'mandatory' => [
                'FirstName', 'f4indexno', 'f6indexno',
                'CurrentProgrammeCode', 'PreviousProgrammeCode', 'Gender',
            ],
            'optional' => [],
        ],
        '/admission/submitInterInstitutionalTransfers' => [
            'section' => '3.15',
            'mandatory' => [
                'FirstName', 'f4indexno', 'f6indexno', 'Gender',
                'CurrentProgrammeCode', 'PreviousProgrammeCode',
            ],
            'optional' => [],
        ],
        '/applicants/getApplicantVerificationStatus' => [
            'section' => '3.16',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/submitEnrolledStudents' => [
            'section' => '3.17',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Gender', 'Nationality', 'DateOfBirth',
                'ProgrammeCategory', 'Specialization', 'AdmissionYear', 'ProgrammeCode',
                'RegistrationNumber', 'ProgrammeName', 'YearOfStudy', 'StudyMode',
                'IsYearRepeat', 'EntryMode', 'Sponsorship', 'PhysicalChallenges',
            ],
            'optional' => ['Mname'],
        ],
        '/applicants/submitGraduates' => [
            'section' => '3.18',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Gender', 'ProgrammeCode',
                'RegistrationNumber', 'FieldOfSpecialization', 'AwardCategory', 'AwardClass',
                'AwardName', 'GPA', 'GraduationYear', 'RegistrationYear', 'PhysicalChallenges',
            ],
            'optional' => ['Mname', 'NationalIdNumber'],
        ],
        '/applicants/submitInstitutionStaff' => [
            'section' => '3.19',
            'mandatory' => [
                'Fname', 'Surname', 'Tittle', 'Gender', 'HighestQualifications',
                'EmploymentStatus', 'StaffSpecialization', 'SourceInstitution',
                'PhysicalChallenges', 'StaffRank', 'StaffRole', 'YearOfBirth',
                'Nationality', 'Email', 'LevelOfTeaching', 'StaffId',
            ],
            'optional' => ['Mname', 'NationalIdNumber'],
        ],
        '/applicants/getInternalTransferStatus' => [
            'section' => '3.20',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/getInterInstitutionalTransferStatus' => [
            'section' => '3.21',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/admission/restoreCancelledAdmission' => [
            'section' => '3.22',
            'mandatory' => ['f4indexno', 'ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/submitStudentsDropOuts' => [
            'section' => '3.23',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Gender', 'YearTerminated', 'YearOfStudy',
                'TerminationReason', 'RegistrationNumber', 'ProgrammeCategory',
                'ProgrammeName', 'ProgrammeCode',
            ],
            'optional' => ['Mname'],
        ],
        '/applicants/submitPostponedStudents' => [
            'section' => '3.24',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Gender', 'RegistrationNumber',
                'YearOfStudy', 'PostponmentYear', 'PostponmentReason',
                'ProgrammeName', 'ProgrammeCode',
            ],
            'optional' => ['Mname'],
        ],
        '/applicants/submitAdmittedNonDegree' => [
            'section' => '3.25',
            'mandatory' => [
                'FirstName', 'F4indexno', 'Gender', 'Nationality', 'Impairment',
                'DateOfBirth', 'ApplicantCategory', 'ProgrammeName', 'ProgrammeCode',
            ],
            'optional' => ['F6indexno', 'CertificateRegNumb'],
        ],
        '/applicants/getNonDegreeAdmittedStatus' => [
            'section' => '3.26',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/submitPostgraduateApplicants' => [
            'section' => '3.27',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Mobilenumber', 'Emailaddress', 'Gender',
                'Nationality', 'Impairment', 'DateOfBirth', 'ProgrammeCategory',
                'BachelorRegNumb', 'SelectedProgrammes', 'EntryMode',
            ],
            'optional' => ['Mname', 'MastersRegNumb', 'NationalIdNumber'],
        ],
        '/applicants/submitAdmittedPostgraduate' => [
            'section' => '3.28',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Mobilenumber', 'Emailaddress', 'Gender',
                'Nationality', 'Impairment', 'DateOfBirth', 'ProgrammeCategory',
                'BachelorRegNumb', 'AdmissionStatus', 'EntryMode',
            ],
            'optional' => ['Mname', 'MastersRegNumb', 'NationalIdNumber', 'ProgrammeAdmitted'],
        ],
        '/applicants/getPostgraduateAdmittedStatus' => [
            'section' => '3.29',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/submitPostgraduateTransfers' => [
            'section' => '3.30',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'Gender',
                'Nationality', 'DateOfBirth', 'ProgrammeCategory',
            ],
            'optional' => ['Mname', 'CurrentProgrammeCode', 'PreviousProgrammeCode'],
        ],
        '/applicants/getPostgraduateTransferStatus' => [
            'section' => '3.31',
            'mandatory' => ['ProgrammeCode'],
            'optional' => [],
        ],
        '/applicants/submitEnrolledPostgraduateStudents' => [
            'section' => '3.32',
            'mandatory' => [
                'Fname', 'Surname', 'F4indexno', 'F6indexno', 'Gender', 'Nationality',
                'YearOfBirth', 'ProgrammeCategory', 'Duration', 'YearFirstRegistered',
                'ExpectedCompletionYear', 'ProgrammeNature', 'ProgrammeCode',
                'RegistrationNumber', 'ProgrammeName', 'YearOfStudy', 'StudyMode',
                'Sponsorship', 'PhysicalChallenges',
            ],
            'optional' => ['Mname'],
        ],
        '/applicants/submitForeignApplicants' => [
            'section' => '3.33',
            'mandatory' => [
                'FirstName', 'Surname', 'Gender', 'Nationality', 'YearOfBirth',
                'ApplicantCategory', 'EmailAddress', 'SelectedProgrammes',
            ],
            'optional' => ['SecondName'],
        ],
        '/applicants/submitForeignAdmittedDirect' => [
            'section' => '3.34',
            'mandatory' => [
                'FirstName', 'Surname', 'Gender', 'Nationality', 'YearOfBirth',
                'ApplicantCategory', 'EmailAddress', 'ProgrammeCode', 'ProgrammeName',
                'F4ForeignResults', 'F4EquivalentResults', 'F6ForeignResults',
                'F6EquivalentResults', 'EquivalenceDetermination', 'AdmissionCriteria',
                'AdmissionStatus',
            ],
            'optional' => ['SecondName', 'OtherQualifications'],
        ],
        '/applicants/submitForeignAdmittedEquivalent' => [
            'section' => '3.35',
            'mandatory' => [
                'FirstName', 'Surname', 'Gender', 'Nationality', 'YearOfBirth',
                'ApplicantCategory', 'EmailAddress', 'ProgrammeCode', 'ProgrammeName',
                'F4ForeignResults', 'F4EquivalentResults', 'DiplomaName',
                'ForeignDiplomaResults', 'DiplomaEquivalenceResults',
                'EquivalenceDetermination', 'AdmissionCriteria', 'AdmissionStatus',
            ],
            'optional' => ['SecondName', 'OtherQualifications'],
        ],
    ];

    /**
     * Every endpoint path defined by spec v4.6.
     *
     * @return list<string>
     */
    public static function paths(): array
    {
        return array_keys(self::SPEC);
    }

    public static function isKnown(string $endpoint): bool
    {
        return isset(self::SPEC[$endpoint]);
    }

    public static function isBulk(string $endpoint): bool
    {
        return in_array($endpoint, self::BULK_ENDPOINTS, true);
    }

    /**
     * Mandatory payload fields for an endpoint, or [] when the endpoint is not
     * part of the spec (fabricated/legacy endpoints validate nothing here).
     *
     * @return list<string>
     */
    public static function mandatoryFields(string $endpoint): array
    {
        return self::SPEC[$endpoint]['mandatory'] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function optionalFields(string $endpoint): array
    {
        return self::SPEC[$endpoint]['optional'] ?? [];
    }

    public static function section(string $endpoint): ?string
    {
        return self::SPEC[$endpoint]['section'] ?? null;
    }

    /**
     * Names of mandatory fields that are absent or blank in a single record.
     *
     * Field-name matching is case-insensitive on purpose: the source spec is
     * internally inconsistent about casing (`f4indexno` in 3.3 vs `F4indexno`
     * in 3.17, `firstname` in 3.3 vs `Firstname` in 3.6), so rejecting a
     * caller for picking the other spelling would be a false negative. The
     * caller's own casing is preserved verbatim when the XML is built.
     *
     * @param  array<string, mixed>  $record
     * @return list<string> missing mandatory field names, in spec order
     */
    public static function missingMandatoryFields(string $endpoint, array $record): array
    {
        $present = [];

        foreach ($record as $key => $value) {
            if (self::isBlank($value)) {
                continue;
            }

            $present[strtolower((string) $key)] = true;
        }

        $missing = [];

        foreach (self::mandatoryFields($endpoint) as $field) {
            if (! isset($present[strtolower($field)])) {
                $missing[] = $field;
            }
        }

        return $missing;
    }

    /**
     * A value counts as supplied when it is a non-empty scalar. `'0'` and `0`
     * are legitimate values (e.g. `Males`/`Females` on 3.7 Populate Dashboard),
     * so `empty()` must not be used here.
     */
    private static function isBlank(mixed $value): bool
    {
        if ($value === null) {
            return true;
        }

        if (is_string($value)) {
            return trim($value) === '';
        }

        if (is_array($value)) {
            return $value === [];
        }

        return false;
    }
}
