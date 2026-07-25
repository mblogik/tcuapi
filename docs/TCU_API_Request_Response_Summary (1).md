# TCU Integrated Admission System API — Request/Response Format Summary

Summary of the **Request Payload** and **Response Payload** formats for all 35 web service methods described in *API Specification Documentation for Integrated Admission System v4.6 (July 2026)*. All requests/responses use XML and share a common envelope: `<Request><UsernameToken><Username/><SessionToken/></UsernameToken><RequestParameters>...</RequestParameters></Request>` and `<Response><ResponseParameters>...</ResponseParameters></Response>`. Only the endpoint-specific payload fields are listed below (the Username/SessionToken header fields are omitted since they repeat on every call).

> ⚠️ **Spec inconsistency to resolve before implementation** — Section 3 (per-endpoint detail) and Section 4 (consolidated resource table) of the source PDF disagree on two URLs:
> - **Cancel/Reject Admission (3.13):** Section 3 says `https://api.tcu.go.tz/admission/reject`; Section 4's table says `https://api.tcu.go.tz/dashboard/reject`.
> - **Request Confirmation Code (3.12):** Section 3 says `https://api.tcu.go.tz/admission/requestConfirmationCode`; Section 4's table says `https://api.tcu.go.tz/dashboard/requestConfirmationCode`.
>
> This summary uses the Section 3 (per-endpoint) URLs throughout, since those come with full request/response detail. Confirm the correct path with TCU (contact below) before building against either one.

---

## 3.1 Check Applicant Status
**Endpoint:** `POST https://api.tcu.go.tz/applicants/checkStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | Varchar, 15 | Mandatory | Form Four Index Number, e.g. "S1001/0012/2014" |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service response code |
| StatusDescription | Varchar, 128 | Description of response code |

---

## 3.2 Add Applicant
**Endpoint:** `POST https://api.tcu.go.tz/applicants/add`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | Varchar, 15 | Mandatory | Form Four Index Number |
| f6indexno | Varchar, 15 | Mandatory | Form Six Index Number |
| Category | Character, 1 | Mandatory | 'A' A-level, 'D' Diploma, 'F' Foundation, 'B' Bachelor degree holders |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Otherf4indexno | Varchar, 100 | Optional | Other Form Four index numbers, comma-separated |
| Otherf6indexno | Varchar, 100 | Optional | Other Form Six index numbers, comma-separated |
| FirstName | Varchar, 30 | Mandatory | First name as on Form Four certificate |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 20 | Insertion status code |
| StatusDescription | Varchar, 128 | Status description |

---

## 3.3 Submit Applicant Programme Choices
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitProgramme`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| firstname | Varchar, 30 | Mandatory | First name |
| f4indexno | Varchar, 15 | Mandatory | Form Four Index Number |
| f6indexno | Varchar, 15 | Mandatory | Form Six Index Number |
| SelectedProgrammes | Varchar, 100 | Mandatory | Comma-separated selected programmes |
| Gender | Varchar, 30 | Mandatory | Applicant's sex |
| MobileNumber | Varchar, 15 | Mandatory | Mobile number |
| OtherMobileNumber | Varchar, 15 | Optional | Next-of-kin mobile number |
| EmailAddress | Varchar, 30 | Mandatory | Email address |
| Category | Character, 1 | Mandatory | Applicant category |
| AdmissionStatus | Varchar, 10 | Mandatory | Admission status |
| ProgrammeAdmitted | Varchar, 10 | Optional | Programme admitted to |
| Reason | Varchar, 100 | Mandatory | Reason for non-admission |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| Impairment | Varchar, 20 | Mandatory | Disability |
| DateOfBirth | Varchar, 12 | Mandatory | Date of birth |
| Otherf4indexno | Varchar, 100 | Optional | Additional A-level sittings |
| Otherf6indexno | Varchar, 100 | Optional | Additional O-level sittings |
| NationalIdNumber | Varchar, 50 | Optional | National ID Number |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.4 Confirm Applicant Selection
**Endpoint:** `POST https://api.tcu.go.tz/admission/confirm`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | Varchar, 15 | Mandatory | Form Four/Six Index Number |
| ConfirmationCode | Varchar, 12 | Mandatory | Confirmation code |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

*Note: HEIs should only treat an applicant as confirmed once TCU returns the confirmation status — another institution can otherwise claim the confirmation.*

---

## 3.5 Unconfirm Admission
**Endpoint:** `POST https://api.tcu.go.tz/admission/unconfirm`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | Varchar, 15 | Mandatory | Form Four Index Number |
| ConfirmationCode | Varchar, 12 | Mandatory | "REJECT" to release a previously confirmed admission |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.6 Resubmit Applicant Details
**Endpoint:** `POST https://api.tcu.go.tz/applicants/resubmit`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Firstname | Varchar, 30 | Mandatory | First name |
| f4indexno | Varchar, 15 | Mandatory | Form Four Index Number |
| f6indexno | Varchar, 15 | Mandatory | Form Six Index Number |
| SelectedProgrammes | Varchar, 100 | Mandatory | Comma-separated programmes |
| MobileNumber | Varchar, 15 | Mandatory | Mobile number |
| OtherMobileNumber | Varchar, 15 | Optional | Other mobile number |
| EmailAddress | Varchar, 30 | Mandatory | Email address |
| AdmissionStatus | Varchar, 10 | Mandatory | Admission status |
| ProgrammeAdmitted | Varchar, 10 | Mandatory | Programme admitted to |
| Reason | Varchar, 100 | Mandatory | Reason for non-admission |
| Category | char, 1 | Mandatory | 'A' Form Six, 'D' Diploma holders |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Otherf4indexno | Varchar, 100 | Optional | Other Form Four index numbers |
| Otherf6indexno | Varchar, 100 | Optional | Other Form Six index numbers |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| Impairment | Varchar, 20 | Mandatory | Disability |
| Date of Birth | Varchar, 12 | Mandatory | Date of birth |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.7 Populate Dashboard
**Endpoint:** `POST https://api.tcu.go.tz/dashboard/populate`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |
| Males | integer, 4 | Mandatory | Number of male applicants |
| Females | integer, 4 | Mandatory | Number of female applicants |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status |

---

## 3.8 Get Admitted Applicants
**Endpoint:** `POST https://api.tcu.go.tz/admission/getAdmitted`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |
| ProgrammeCode | Varchar, 5 | Programme code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| f6indexno | Varchar, 15 | Form Six Index Number |
| MobileNumber | Varchar, 15 | Applicant's mobile number |
| EmailAddress | Varchar, 70 | Applicant's email address |
| AdmissionStatus | Varchar, 128 | Applicant's admission status |

---

## 3.9 Get Programmes with Admitted Candidates
**Endpoint:** `POST https://api.tcu.go.tz/admission/getProgrammes`

**Request Payload:** None (header only — Username/SessionToken)

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |
| ProgrammeCode | Varchar, 5 | Programme code |
| NumberOfApplicant | Integer | Number of applicants |

---

## 3.10 Get Applicants' Admission Status
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| AdmissionStatus | Varchar, 100 | Applicant's admission status |

---

## 3.11 Get a List of Confirmed Applicants
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getConfirmed`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | String, 5 | Mandatory | Programme code |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| ProgrammeCode | Varchar, 5 | Programme code |
| f4indexno | Varchar, 15 | List of index numbers |
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |
| ConfirmationStatusCode | Varchar, 5 | Confirmation status code |

---

## 3.12 Request Confirmation Code
**Endpoint:** `POST https://api.tcu.go.tz/admission/requestConfirmationCode`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | String, 5 | Mandatory | Form Four Index Number |
| MobileNumber | String, 12 | Mandatory | Mobile number |
| EmailAddress | String, 50 | Mandatory | Email address |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | List of index numbers |
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.13 Cancel/Reject Admission
**Endpoint:** `POST https://api.tcu.go.tz/admission/reject`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | String, 15 | Mandatory | Form Four Index Number |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | List of index numbers |
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.14 Submit Internal Transfers
**Endpoint:** `POST https://api.tcu.go.tz/admission/submitInternalTransfers`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 30 | Mandatory | First name |
| f4indexno | String, 15 | Mandatory | Form Four Index Number |
| f6indexno | String, 15 | Mandatory | Form Six Index Number |
| CurrentProgrammeCode | Varchar, 5 | Mandatory | Current programme code |
| PreviousProgrammeCode | Varchar, 5 | Mandatory | Previous programme code |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | List of index numbers |
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.15 Submit Inter-Institutional Transfers
**Endpoint:** `POST https://api.tcu.go.tz/admission/submitInterInstitutionalTransfers`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 30 | Mandatory | First name |
| f4indexno | String, 15 | Mandatory | Form Four Index Number |
| f6indexno | String, 15 | Mandatory | Form Six Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| CurrentProgrammeCode | Varchar, 5 | Mandatory | Current programme code |
| PreviousProgrammeCode | Varchar, 5 | Mandatory | Previous programme code |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | List of index numbers |
| StatusCode | Varchar, 20 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.16 Get Applicants' Verification Status
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getApplicantVerificationStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| AdmissionStatus | Varchar, 100 | Applicant's admission status |
| VerificationStatusCode | Varchar, 6 | Applicant's verification status code |

---

## 3.17 Submit Enrolled/Registered Students (Undergraduate)
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitEnrolledStudents`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | First name |
| Mname | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| DateOfBirth | Year, 4 | Mandatory | Year of birth |
| ProgrammeCategory | Varchar, 50 | Mandatory | Programme category, e.g. "Bachelor Degree" |
| Specialization | Varchar, 50 | Mandatory | Field of specialization |
| AdmissionYear | Year, 4 | Mandatory | Year admitted, e.g. 2018 |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme Code |
| RegistrationNumber | Varchar, 50 | Mandatory | Registration number |
| ProgrammeName | Varchar, 200 | Mandatory | Programme name |
| YearOfStudy | Varchar, 15 | Mandatory | Year of study |
| StudyMode | Varchar, 15 | Mandatory | Mode of study |
| IsYearRepeat | Varchar, 3 | Mandatory | "YES"/"No" — repeating a year |
| EntryMode | Varchar, 10 | Mandatory | Mode of entry, e.g. "Form Six"/"Diploma" |
| Sponsorship | Varchar, 150 | Mandatory | Sponsorship info, e.g. "HESLB" |
| PhysicalChallenges | Varchar, 150 | Mandatory | Physical challenges/impairments |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| RegistrationNumber | Varchar, 35 | Registration Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.18 Submit Graduates
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitGraduates`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | First name |
| Mname | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme Code |
| RegistrationNumber | Varchar, 50 | Mandatory | Registration number |
| FieldOfSpecialization | Varchar, 255 | Mandatory | Area of specialization |
| AwardCategory | Varchar, 100 | Mandatory | e.g. "Bachelor Degree" |
| AwardClass | Varchar, 30 | Mandatory | e.g. "First Class" |
| AwardName | Varchar, 255 | Mandatory | Name of award/programme |
| GPA | Varchar, 5 | Mandatory | Overall scored GPA |
| GraduationYear | Varchar, 6 | Mandatory | Year of graduation |
| RegistrationYear | Varchar, 6 | Mandatory | Year registered |
| NationalIdNumber | Varchar, 30 | Optional | National ID Number (NIDA) |
| PhysicalChallenges | Varchar, 200 | Mandatory | Disability/impairment |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| RegistrationNumber | Varchar, 35 | Registration Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.19 Submit Institution Staff
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitInstitutionStaff`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | Staff first name |
| Mname | Varchar, 35 | Optional | Staff middle/second name |
| Surname | Varchar, 35 | Mandatory | Staff surname |
| Tittle | Varchar, 5 | Mandatory | Staff title/salutation |
| Gender | Varchar, 6 | Mandatory | Staff sex |
| HighestQualifications | Varchar, 20 | Mandatory | Highest education, e.g. PhD |
| EmploymentStatus | Varchar, 50 | Mandatory | e.g. "Full Time" |
| StaffSpecialization | Varchar, 255 | Mandatory | Field of specialization, e.g. ICT |
| SourceInstitution | Varchar, 200 | Mandatory | Institution permanently employed at |
| PhysicalChallenges | Varchar, 255 | Mandatory | Physical challenges/impairment |
| StaffRank | Varchar, 255 | Mandatory | e.g. Senior Lecturer, Director |
| StaffRole | Varchar, 50 | Mandatory | e.g. "Academic Staff"/"Administrative Staff" |
| YearOfBirth | Varchar, 6 | Mandatory | Year of birth |
| Nationality | Varchar, 255 | Mandatory | Staff nationality |
| Email | Varchar, 255 | Mandatory | Staff email |
| LevelOfTeaching | Varchar, 255 | Mandatory | Highest teaching level allowed |
| StaffId | Varchar, 255 | Mandatory | Staff Identification Number |
| NationalIdNumber | Varchar, 30 | Optional | National ID Number (NIDA) |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StaffId | Varchar, 35 | Staff Identification Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.20 Get Verification Status — Internally Transferred Students
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getInternalTransferStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| VerificationStatus | Varchar, 100 | TCU verification status |
| VerificationStatusCode | Varchar, 6 | TCU verification status code |

---

## 3.21 Get Verification Status — Inter-Institutional Transferred Students
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getInterInstitutionalTransferStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 5 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| VerificationStatus | Varchar, 100 | TCU verification status |
| VerificationStatusCode | Varchar, 6 | TCU verification status code |

---

## 3.22 Restore the Cancelled Admission
**Endpoint:** `POST https://api.tcu.go.tz/admission/restoreCancelledAdmission`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| f4indexno | Varchar, 20 | Mandatory | Form Four Index Number |
| ProgrammeCode | Varchar, 8 | Mandatory | Programme code per Undergraduate Admissions Guidebook |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| f4indexno | Varchar, 15 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service response status code |
| StatusDescription | Varchar, 128 | Description of status code |

---

## 3.23 Submit Students' Dropouts
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitStudentsDropOuts`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | First name |
| Mname | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| F4indexno | Varchar, 20 | Mandatory | Form Four Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| YearTerminated | Varchar, 4 | Mandatory | Year studies terminated |
| YearOfStudy | Varchar, 15 | Mandatory | Year of study |
| TerminationReason | Varchar, 255 | Mandatory | Reason for dropout |
| RegistrationNumber | Varchar, 255 | Mandatory | Registration number |
| ProgrammeCategory | Varchar, 255 | Mandatory | Programme level |
| ProgrammeName | Varchar, 255 | Mandatory | Programme name |
| ProgrammeCode | Varchar, 255 | Mandatory | Programme code per Undergraduate Admissions Guidebook |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.24 Submit Students Who Postponed Studies
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitPostponedStudents`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | First name |
| Mname | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| F4indexno | Varchar, 20 | Mandatory | Form Four Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| RegistrationNumber | Varchar, 255 | Mandatory | Registration number |
| YearOfStudy | Varchar, 15 | Mandatory | Year of study |
| PostponmentYear | Varchar, 255 | Mandatory | Postponement year, e.g. 2018 |
| PostponmentReason | Varchar, 255 | Mandatory | Reason for postponing |
| ProgrammeName | Varchar, 255 | Mandatory | Programme name |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme code per Undergraduate Admissions Guidebook |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.25 Submit Admitted Students into Non-Degree Programmes
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitAdmittedNonDegree`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 30 | Mandatory | First name |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| F6indexno | Varchar, 35 | Optional | Form Six Index Number |
| CertificateRegNumb | Varchar, 55 | Optional | Certificate reg. number, or AVN for diploma holders |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 255 | Mandatory | Nationality |
| Impairment | Varchar, 255 | Mandatory | Disability |
| DateOfBirth | Varchar, 15 | Mandatory | Date of birth, e.g. "28-02-1978" |
| ApplicantCategory | Varchar, 255 | Mandatory | e.g. "Diploma"/"Certificate"/"Foundation programme" |
| ProgrammeName | Varchar, 255 | Mandatory | Programme name |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme code per Undergraduate Admissions Guidebook |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.26 Get Verification Status — Non-Degree Admitted Students
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getNonDegreeAdmittedStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 10 | Mandatory | Programme code per TCU Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| AdmissionStatus | Varchar, 100 | Admission verification status |
| VerificationStatusCode | Varchar, 6 | Admission verification status code |

---

## 3.27 Submit Applicants Applied for Postgraduate Programmes
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitPostgraduateApplicants`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 255 | Mandatory | First name |
| Mname | Varchar, 255 | Optional | Second name |
| Surname | Varchar, 255 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| Mobilenumber | Varchar, 35 | Mandatory | Mobile number |
| Emailaddress | Varchar, 60 | Mandatory | Email address |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 255 | Mandatory | Nationality |
| Impairment | Varchar, 255 | Mandatory | Disability |
| DateOfBirth | Varchar, 15 | Mandatory | Date of birth, e.g. "28-02-1978" |
| ProgrammeCategory | Varchar, 255 | Mandatory | e.g. "Masters Degree"/"Doctorate Degree" |
| BachelorRegNumb | Varchar, 100 | Mandatory | Bachelor registration number |
| MastersRegNumb | Varchar, 100 | Optional | Masters registration number |
| NationalIdNumber | Varchar, 255 | Optional | National ID Number (NIN) |
| SelectedProgrammes | Varchar, 255 | Mandatory | Programme codes applied for, per Postgraduate Admissions Guidebook |
| EntryMode | Varchar, 255 | Mandatory | Mode of entry |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.28 Submit Admitted Students into Postgraduate Programmes
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitAdmittedPostgraduate`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 255 | Mandatory | First name |
| Mname | Varchar, 255 | Optional | Second name |
| Surname | Varchar, 255 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| Mobilenumber | Varchar, 35 | Mandatory | Mobile number |
| Emailaddress | Varchar, 60 | Mandatory | Email address |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 255 | Mandatory | Nationality |
| Impairment | Varchar, 255 | Mandatory | Disability |
| DateOfBirth | Varchar, 15 | Mandatory | Date of birth |
| ProgrammeCategory | Varchar, 255 | Mandatory | e.g. "Masters Degree"/"Doctorate Degree" |
| BachelorRegNumb | Varchar, 100 | Mandatory | Bachelor registration number |
| MastersRegNumb | Varchar, 100 | Optional | Masters registration number |
| NationalIdNumber | Varchar, 255 | Optional | National ID Number (NIN) |
| ProgrammeAdmitted | Varchar, 10 | Optional | Programme admitted to |
| AdmissionStatus | Varchar, 255 | Mandatory | Admission status |
| EntryMode | Varchar, 255 | Mandatory | Mode of entry |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.29 Get Verification Status — Admitted Postgraduate Students
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getPostgraduateAdmittedStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 10 | Mandatory | Programme code per TCU Postgraduate Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| AdmissionStatus | Varchar, 255 | Admission verification status |
| VerificationStatusCode | Varchar, 6 | Admission verification status code |

---

## 3.30 Submit Transferred Students Between Postgraduate Programmes
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitPostgraduateTransfers`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 255 | Mandatory | First name |
| Mname | Varchar, 255 | Optional | Second name |
| Surname | Varchar, 255 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 255 | Mandatory | Nationality |
| DateOfBirth | Varchar, 15 | Mandatory | Date of birth |
| ProgrammeCategory | Varchar, 255 | Mandatory | e.g. "Masters Degree"/"Doctorate Degree" |
| CurrentProgrammeCode | Varchar, 10 | Optional | Programme code transferring to |
| PreviousProgrammeCode | Varchar, 10 | Optional | Programme previously admitted to |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| F4indexno | Varchar, 20 | Form Four Index Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.31 Get Verification Status — Transferred Postgraduate Students
**Endpoint:** `POST https://api.tcu.go.tz/applicants/getPostgraduateTransferStatus`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| ProgrammeCode | Varchar, 10 | Mandatory | Programme code per TCU Postgraduate Guide Book |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| StatusCode | Varchar, 50 | Service status code |
| StatusDescription | Varchar, 128 | Description of status code |
| f4indexno | Varchar, 15 | Form Four Index Number |
| VerificationStatus | Varchar, 255 | Admission verification status |
| VerificationStatusCode | Varchar, 6 | Admission verification status code |

---

## 3.32 Submit Enrolled/Registered Students (Postgraduate)
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitEnrolledPostgraduateStudents`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| Fname | Varchar, 35 | Mandatory | First name |
| Mname | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| F4indexno | Varchar, 35 | Mandatory | Form Four Index Number |
| F6indexno | Varchar, 35 | Mandatory | Form Six Index Number/AVN |
| Gender | Varchar, 2 | Mandatory | Applicant's sex |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| YearOfBirth | Year, 4 | Mandatory | Year of birth |
| ProgrammeCategory | Varchar, 50 | Mandatory | e.g. "Masters Degree" |
| Duration | Int, 4 | Mandatory | Programme duration (months) |
| YearFirstRegistered | Varchar, 9 | Mandatory | Academic year first registered, e.g. 2018/2019 |
| ExpectedCompletionYear | Varchar, 9 | Mandatory | Expected completion academic year |
| ProgrammeNature | Varchar, 50 | Mandatory | e.g. Coursework and Dissertation, Thesis |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme Code |
| RegistrationNumber | Varchar, 50 | Mandatory | Registration number |
| ProgrammeName | Varchar, 200 | Mandatory | Programme name |
| YearOfStudy | Varchar, 15 | Mandatory | Year of study |
| StudyMode | Varchar, 15 | Mandatory | Mode of study |
| Sponsorship | Varchar, 150 | Mandatory | Sponsorship info, e.g. "HESLB" |
| PhysicalChallenges | Varchar, 150 | Mandatory | Physical challenges/impairments |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| RegistrationNumber | Varchar, 35 | Registration Number |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.33 Submit Foreign Applicants (Bachelor's Degree Programmes)
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitForeignApplicants`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 35 | Mandatory | First name per academic certificate |
| SecondName | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname per academic certificate |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| YearOfBirth | Year, 4 | Mandatory | Year of birth |
| ApplicantCategory | Varchar, 15 | Mandatory | Direct or Equivalent qualifications |
| EmailAddress | Varchar, 50 | Mandatory | Email address |
| SelectedProgrammes | Varchar, 100 | Mandatory | Programmes applied for, comma-separated |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| EmailAddress | Varchar, 128 | Email Address |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.34 Submit Admitted Foreigners (Bachelor's Degree, Direct Entry)
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitForeignAdmittedDirect`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 35 | Mandatory | First name per academic certificate |
| SecondName | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| YearOfBirth | Year, 4 | Mandatory | Year of birth |
| ApplicantCategory | Varchar, 15 | Mandatory | Direct or Equivalent |
| EmailAddress | Varchar, 50 | Mandatory | Email address |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme Code |
| ProgrammeName | Varchar, 200 | Mandatory | Programme name |
| F4ForeignResults | Varchar, 300 | Mandatory | Form Four foreign results |
| F4EquivalentResults | Varchar, 300 | Mandatory | Form Four CSEE-equivalent results |
| F6ForeignResults | Varchar, 300 | Mandatory | Form Six foreign results |
| F6EquivalentResults | Varchar, 300 | Mandatory | Form Six ACSE-equivalent results |
| OtherQualifications | Varchar, 300 | Optional | Any other qualifications used |
| EquivalenceDetermination | Varchar, 300 | Mandatory | How equivalence was determined |
| AdmissionCriteria | Varchar, 300 | Mandatory | Criteria used for admission |
| AdmissionStatus | Varchar, 128 | Mandatory | Applicant's admission status |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| EmailAddress | Varchar, 128 | Email Address |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## 3.35 Submit Admitted Foreigners (Bachelor's Degree, Equivalent Entry)
**Endpoint:** `POST https://api.tcu.go.tz/applicants/submitForeignAdmittedEquivalent`

**Request Payload**
| Field | Type/Length | Usage | Description |
|---|---|---|---|
| FirstName | Varchar, 35 | Mandatory | First name per academic certificate |
| SecondName | Varchar, 35 | Optional | Middle/Second name |
| Surname | Varchar, 35 | Mandatory | Surname |
| Gender | Varchar, 6 | Mandatory | Applicant's sex |
| Nationality | Varchar, 50 | Mandatory | Nationality |
| YearOfBirth | Year, 4 | Mandatory | Year of birth |
| ApplicantCategory | Varchar, 15 | Mandatory | Direct or Equivalent |
| EmailAddress | Varchar, 50 | Mandatory | Email address |
| ProgrammeCode | Varchar, 10 | Mandatory | Programme Code |
| ProgrammeName | Varchar, 200 | Mandatory | Programme name |
| F4ForeignResults | Varchar, 300 | Mandatory | Form Four foreign results |
| F4EquivalentResults | Varchar, 300 | Mandatory | Form Four CSEE-equivalent results |
| DiplomaName | Varchar, 200 | Mandatory | Diploma name per certificate |
| ForeignDiplomaResults | Varchar, 400 | Mandatory | Foreign diploma results/GPA used for admission |
| DiplomaEquivalenceResults | Varchar, 400 | Mandatory | Diploma equivalence results (Grade/GPA) |
| OtherQualifications | Varchar, 300 | Optional | Any other qualifications used |
| EquivalenceDetermination | Varchar, 300 | Mandatory | How equivalence was determined |
| AdmissionCriteria | Varchar, 300 | Mandatory | Criteria used for admission |
| AdmissionStatus | Varchar, 128 | Mandatory | Applicant's admission status |

**Response Payload**
| Field | Type/Length | Description |
|---|---|---|
| EmailAddress | Varchar, 128 | Email Address |
| StatusCode | Varchar, 50 | Service Status Code |
| StatusDescription | Varchar, 128 | Description of Status Code |

---

## Section 4 — Consolidated API Resources & Endpoints

This is the doc's own quick-reference table grouping endpoints by resource. It's mostly a cross-check against Section 3 (see the URL discrepancies flagged at the top of this file), grouped as:

- **Applicants resource:** add, resubmit, checkStatus, getStatus, getConfirmed, submitProgramme, getApplicantVerificationStatus, submitEnrolledStudents, submitEnrolledPostgraduateStudents, submitGraduates, submitInstitutionStaff, getInternalTransferStatus, getInterInstitutionalTransferStatus, submitStudentsDropOuts, submitPostponedStudents, submitAdmittedNonDegree, getNonDegreeAdmittedStatus, submitPostgraduateApplicants, submitAdmittedPostgraduate, getPostgraduateAdmittedStatus, submitPostgraduateTransfers, getPostgraduateTransferStatus, submitForeignApplicants, submitForeignAdmittedDirect, submitForeignAdmittedEquivalent
- **Admission resource:** restoreCancelledAdmission, Confirm, Unconfirm, getProgrammes, getAdmitted, reject, requestConfirmationCode, submitInterInstitutionalTransfers, submitInternalTransfers
- **Dashboard resource:** populate

All base under `https://api.tcu.go.tz/` — path prefixes are `/applicants/`, `/admission/`, or `/dashboard/` depending on resource (see individual endpoints above; note the two flagged conflicts).

---

## Section 5 — Message Codes and Descriptions

Status/error codes returned in `StatusCode`/`VerificationStatusCode` fields across all endpoints. An implementing agent needs this table to correctly branch on responses.

| Code | Message | Description |
|---|---|---|
| 200 | SUCCESSFUL | Operation was performed successfully. |
| 201 | PRIOR ADMISSION | Applicant record was found in prior admission list. |
| 202 | CLEAR | Applicant has no prior admission. |
| 203 | ALREADY ADMITTED | Applicant is already admitted in current admission cycle. |
| 204 | SESSION TOKEN DOES NOT EXIST | The given session token does not exist in system; contact system administrator. |
| 205 | MALFORMED XML REQUEST | Invalid XML request. |
| 206 | EMPTY FORM FOUR INDEX NUMBER | Form four index number cannot be null. |
| 207 | OPERATION FAIL | Data was not successfully submitted to TCU. |
| 208 | DUPLICATE RECORD | The applicant has already been submitted previously. |
| 209 | RE-SUBMITTED SUCCESSFUL | The applicant has already been re-submitted previously. |
| 210 | NOT FOUND | No record found. |
| 211 | MANDATORY PARAMETERS | Empty mandatory parameters. |
| 212 | CONFIRMED SUCCESSFUL | Applicant successfully confirmed. |
| 213 | CONFIRM TO OTHER HLI | Applicant has already confirmed to other institution. |
| 214 | CONFIRM TO YOUR HLI | Applicant has already confirmed to this institution. |
| 215 | NO MULTIPLE ADMISSION | The applicant has no multiple admission. |
| 216 | PROGRAMME CAPACITY IS FULL | The programme capacity is full; no more confirmations allowed. |
| 217 | INVALID CONFIRMATION CODE | Invalid confirmation code. |
| 218 | UN-CONFIRMED SUCCESSFULLY | Un-confirmed successfully. |
| 219 | OPERATION FAILED | Failed to un-confirm the admission. |
| 220 | NOT CONFIRMED | The applicant has not confirmed admission to any institution. |
| 221 | FAILED TO UN-CONFIRM | Unable to un-confirm since the applicant has not confirmed to this institution. |
| 222 | CONFIRMATION CODE SENT TO EMAIL | Confirmation code has been sent to your email address. |
| 223 | CONFIRMATION CODE SENT TO EMAIL AND SMS | Confirmation code sent to your email address and mobile number. |
| 224 | NO ADMISSION FOUND | You have no admission to this institution. |
| 225 | MULTIPLE ADMISSION | The applicant has multiple admissions. |
| 226 | SINGLE ADMISSION | The applicant has single admission. |
| 227 | OPERATION NOT ALLOWED | Operation not allowed at the moment. |
| 228 | NOT CANCELLED ADMISSION HERE | Applicant has not cancelled admission in this programme. |
| 229 | NOT CANCELLED ADMISSION ANYWHERE | Applicant has not cancelled admission in any institution. |
| 230 | ADMISSION RESTORED | Applicant admission restored successfully. |
| 231 | APPLICANT CLEARED | Applicant cleared by the Commission. |
| 232 | APPLICANT NOT CLEARED | Applicant NOT cleared by the Commission. |
| 233 | CONFIRMED ADMISSION IN THIS PROGRAMME | Applicant confirmed in this programme. |
| 234 | CONFIRMED ADMISSION TO OTHER INSTITUTION | Applicant confirmed to other HLI. |

---

## Section 6 — Automated Processes

Behavior an implementing system must replicate outside of direct request/response calls:

**a. Send SMS/email to applicants**
- For each applicant with multiple admissions, send an SMS and/or email containing: Form Four index number, confirmation code, confirmation deadline, and a directive to confirm with one HLI only.
- The applicant uses that code to confirm via the HEI's online system, which calls the **Confirm Applicant Selection** API (3.4).
- Mobile number and email address must be **mandatory** fields for every applicant during the application phase.

**b. Broadcast admission status**
- TCU **pushes** each applicant's final admission status to HEIs. Possible statuses: clear admission, multiple admissions, unqualified, name mismatch, prior admission.
- HEIs populate their own systems from this so students can get feedback.
- HEIs can also **pull** their own applicant/status lists via **Get applicants' Admission Status** (3.10).

---

## Section 7 — APIs/Processes on HEIs' Online Systems (PUSH vs PULL direction)

Maps each Section 3 endpoint to its direction of data flow from the HEI's perspective — whether the HEI system is the caller pushing data to TCU, or pulling/downloading data from TCU.

| # | Process | Direction | Maps to |
|---|---|---|---|
| 7.1 | Check Status | Check eligibility | 3.1 |
| 7.2 | Get Admission Status | PULL — download admission status of all applicants in a programme | 3.10 |
| 7.3 | Populate Dashboard | PUSH — upload application summary stats | 3.7 |
| 7.4 | Add Applicant(s) | PUSH — upload f4indexno/f6indexno | 3.2 |
| 7.5 | Submit Applicant Programme | PUSH — selected programmes, admission outcome, contacts | 3.3 |
| 7.6 | Resubmit Applicant(s) | PUSH — changed applicant details | 3.6 |
| 7.7 | Get Applicant Status | PULL — all applicants in a given programme | 3.10 |
| 7.8 | Get list of confirmed applicants | PULL — confirmed applicants (multiple-admission cases) | 3.11 |
| 7.9 | Confirm Admission | PUSH — confirmation code entered by applicant | 3.4 |
| 7.10 | Unconfirm Admission | PUSH — applicant rejected admission | 3.5 |
| 7.11 | Request Confirmation Code | PUSH — applicant requests a code | 3.12 |
| 7.12 | Cancel/Reject Admission | PUSH — applicant requests cancellation | 3.13 |
| 7.13 | Submit inter-institutional transfers | PUSH | 3.15 |
| 7.14 | Submit internal transfers | PUSH | 3.14 |
| 7.15 | Get Applicant's Verification Status | PULL | 3.16 |
| 7.16 | Get Programmes | PULL — programme codes with selected applicants | 3.9 |
| 7.17 | Submit undergraduate enrolled/registered students | PUSH | 3.17 |
| 7.18 | Submit graduates | PUSH — all levels (Certificate–PhD) | 3.18 |
| 7.19 | Submit Institution Staff | PUSH | 3.19 |
| 7.20 | Get verification status — internal transfers | PULL | 3.20 |
| 7.21 | Get verification status — inter-institutional transfers | PULL | 3.21 |
| 7.22 | Restore cancelled admission | PUSH | 3.22 |
| 7.23 | Submit students drop-outs | PUSH | 3.23 |
| 7.24 | Submit students who postponed studies | PUSH | 3.24 |
| 7.25 | Submit admitted students into non-degree programmes | PUSH | 3.25 |
| 7.26 | Get verification status — non-degree admitted students | PULL | 3.26 |
| 7.27 | Submit applicants applied for Postgraduate programmes | PUSH | 3.27 |
| 7.28 | Submit admitted students into Postgraduate programmes | PUSH | 3.28 |
| 7.29 | Get verification status — Postgraduate admitted students | PULL | 3.29 |
| 7.30 | Submit transferred students between Postgraduate programmes | PUSH | 3.30 |
| 7.31 | Get verification status — Postgraduate transfers | PULL | 3.31 |
| 7.32 | Submit postgraduate enrolled/registered students | PUSH | 3.32 |
| 7.33 | Submit foreign applicants (bachelor's) | PUSH | 3.33 |
| 7.34 | Submit admitted foreigners (Direct Entry) | PUSH | 3.34 |
| 7.35 | Submit admitted foreigners (Equivalent Entry) | PUSH | 3.35 |

---

## Section 8 — Contact Details

For any enquiries: **es@tcu.go.tz** or **ict@tcu.go.tz**, phone **+255 (0) 22 2113691**. Use this to resolve the URL discrepancy flagged at the top of this document before finalizing an implementation.

---

## Section 9 — Mandatory Field Validation Checklist

For each endpoint, the fields that must be present and non-empty before calling the API (per the spec's Usage column), plus a count. Use this to build client-side/pre-flight validation instead of relying on TCU to catch missing fields via `211 – MANDATORY PARAMETERS` (or `206`) after the round-trip. `Username` and `SessionToken` are mandatory header fields on **every** call and are omitted below since they're constant across all 35 endpoints.

| # | Endpoint | Mandatory fields (must validate before sending) | Optional fields |
|---|---|---|---|

| 1 | 3.1 Check Applicant Status | **(1)** `f4indexno` | — |
| 2 | 3.2 Add Applicant | **(5)** `f4indexno`, `f6indexno`, `Category`, `Gender`, `FirstName` | `Otherf4indexno`, `Otherf6indexno` |
| 3 | 3.3 Submit Applicant Programme Choices | **(13)** `firstname`, `f4indexno`, `f6indexno`, `SelectedProgrammes`, `Gender`, `MobileNumber`, `EmailAddress`, `Category`, `AdmissionStatus`, `Reason`, `Nationality`, `Impairment`, `DateOfBirth` | `OtherMobileNumber`, `ProgrammeAdmitted`, `Otherf4indexno`, `Otherf6indexno`, `NationalIdNumber` |
| 4 | 3.4 Confirm Applicant Selection | **(2)** `f4indexno`, `ConfirmationCode` | — |
| 5 | 3.5 Unconfirm Admission | **(2)** `f4indexno`, `ConfirmationCode` | — |
| 6 | 3.6 Resubmit Applicant Details | **(14)** `Firstname`, `f4indexno`, `f6indexno`, `SelectedProgrammes`, `MobileNumber`, `EmailAddress`, `AdmissionStatus`, `ProgrammeAdmitted`, `Reason`, `Category`, `Gender`, `Nationality`, `Impairment`, `Date of Birth` | `OtherMobileNumber`, `Otherf4indexno`, `Otherf6indexno` |
| 7 | 3.7 Populate Dashboard | **(3)** `ProgrammeCode`, `Males`, `Females` | — |
| 8 | 3.8 Get Admitted Applicants | **(1)** `ProgrammeCode` | — |
| 9 | 3.9 Get Programmes with Admitted Candidates | *(no body — header only)* | — |
| 10 | 3.10 Get applicants' Admission Status | **(1)** `ProgrammeCode` | — |
| 11 | 3.11 Get a list of confirmed applicants | **(1)** `ProgrammeCode` | — |
| 12 | 3.12 Request confirmation code | **(3)** `f4indexno`, `MobileNumber`, `EmailAddress` | — |
| 13 | 3.13 Cancel/Reject Admission | **(1)** `f4indexno` | — |
| 14 | 3.14 Submit Internal Transfers | **(6)** `FirstName`, `f4indexno`, `f6indexno`, `CurrentProgrammeCode`, `PreviousProgrammeCode`, `Gender` | — |
| 15 | 3.15 Submit Inter-Institutional Transfers | **(6)** `FirstName`, `f4indexno`, `f6indexno`, `Gender`, `CurrentProgrammeCode`, `PreviousProgrammeCode` | — |
| 16 | 3.16 Get applicants' Verification Status | **(1)** `ProgrammeCode` | — |
| 17 | 3.17 Submit enrolled/registered students (undergraduate) | **(18)** `Fname`, `Surname`, `F4indexno`, `Gender`, `Nationality`, `DateOfBirth`, `ProgrammeCategory`, `Specialization`, `AdmissionYear`, `ProgrammeCode`, `RegistrationNumber`, `ProgrammeName`, `YearOfStudy`, `StudyMode`, `IsYearRepeat`, `EntryMode`, `Sponsorship`, `PhysicalChallenges` | `Mname` |
| 18 | 3.18 Submit graduates | **(14)** `Fname`, `Surname`, `F4indexno`, `Gender`, `ProgrammeCode`, `RegistrationNumber`, `FieldOfSpecialization`, `AwardCategory`, `AwardClass`, `AwardName`, `GPA`, `GraduationYear`, `RegistrationYear`, `PhysicalChallenges` | `Mname`, `NationalIdNumber` |
| 19 | 3.19 Submit Institution Staff | **(16)** `Fname`, `Surname`, `Tittle`, `Gender`, `HighestQualifications`, `EmploymentStatus`, `StaffSpecialization`, `SourceInstitution`, `PhysicalChallenges`, `StaffRank`, `StaffRole`, `YearOfBirth`, `Nationality`, `Email`, `LevelOfTeaching`, `StaffId` | `Mname`, `NationalIdNumber` |
| 20 | 3.20 Get verification status (internal transfers) | **(1)** `ProgrammeCode` | — |
| 21 | 3.21 Get verification status (inter-institutional transfers) | **(1)** `ProgrammeCode` | — |
| 22 | 3.22 Restore the cancelled admission | **(2)** `f4indexno`, `ProgrammeCode` | — |
| 23 | 3.23 Submit students' dropouts | **(11)** `Fname`, `Surname`, `F4indexno`, `Gender`, `YearTerminated`, `YearOfStudy`, `TerminationReason`, `RegistrationNumber`, `ProgrammeCategory`, `ProgrammeName`, `ProgrammeCode` | `Mname` |
| 24 | 3.24 Submit students who postponed studies | **(10)** `Fname`, `Surname`, `F4indexno`, `Gender`, `RegistrationNumber`, `YearOfStudy`, `PostponmentYear`, `PostponmentReason`, `ProgrammeName`, `ProgrammeCode` | `Mname` |
| 25 | 3.25 Submit admitted students into non-degree programmes | **(9)** `FirstName`, `F4indexno`, `Gender`, `Nationality`, `Impairment`, `DateOfBirth`, `ApplicantCategory`, `ProgrammeName`, `ProgrammeCode` | `F6indexno`, `CertificateRegNumb` |
| 26 | 3.26 Get verification status (non-degree admitted students) | **(1)** `ProgrammeCode` | — |
| 27 | 3.27 Submit applicants applied for Postgraduate programmes | **(13)** `Fname`, `Surname`, `F4indexno`, `Mobilenumber`, `Emailaddress`, `Gender`, `Nationality`, `Impairment`, `DateOfBirth`, `ProgrammeCategory`, `BachelorRegNumb`, `SelectedProgrammes`, `EntryMode` | `Mname`, `MastersRegNumb`, `NationalIdNumber` |
| 28 | 3.28 Submit admitted students into Postgraduate programmes | **(13)** `Fname`, `Surname`, `F4indexno`, `Mobilenumber`, `Emailaddress`, `Gender`, `Nationality`, `Impairment`, `DateOfBirth`, `ProgrammeCategory`, `BachelorRegNumb`, `AdmissionStatus`, `EntryMode` | `Mname`, `MastersRegNumb`, `NationalIdNumber`, `ProgrammeAdmitted` |
| 29 | 3.29 Get verification status (Postgraduate admitted students) | **(1)** `ProgrammeCode` | — |
| 30 | 3.30 Submit transferred students (Postgraduate to Postgraduate) | **(7)** `Fname`, `Surname`, `F4indexno`, `Gender`, `Nationality`, `DateOfBirth`, `ProgrammeCategory` | `Mname`, `CurrentProgrammeCode`, `PreviousProgrammeCode` |
| 31 | 3.31 Get verification status (Postgraduate transfers) | **(1)** `ProgrammeCode` | — |
| 32 | 3.32 Submit enrolled/registered students (postgraduate) | **(19)** `Fname`, `Surname`, `F4indexno`, `F6indexno`, `Gender`, `Nationality`, `YearOfBirth`, `ProgrammeCategory`, `Duration`, `YearFirstRegistered`, `ExpectedCompletionYear`, `ProgrammeNature`, `ProgrammeCode`, `RegistrationNumber`, `ProgrammeName`, `YearOfStudy`, `StudyMode`, `Sponsorship`, `PhysicalChallenges` | `Mname` |
| 33 | 3.33 Submit foreign applicants (bachelor's degree) | **(8)** `FirstName`, `Surname`, `Gender`, `Nationality`, `YearOfBirth`, `ApplicantCategory`, `EmailAddress`, `SelectedProgrammes` | `SecondName` |
| 34 | 3.34 Submit admitted foreigners (bachelor's, Direct Entry) | **(16)** `FirstName`, `Surname`, `Gender`, `Nationality`, `YearOfBirth`, `ApplicantCategory`, `EmailAddress`, `ProgrammeCode`, `ProgrammeName`, `F4ForeignResults`, `F4EquivalentResults`, `F6ForeignResults`, `F6EquivalentResults`, `EquivalenceDetermination`, `AdmissionCriteria`, `AdmissionStatus` | `SecondName`, `OtherQualifications` |
| 35 | 3.35 Submit admitted foreigners (bachelor's, Equivalent Entry) | **(17)** `FirstName`, `Surname`, `Gender`, `Nationality`, `YearOfBirth`, `ApplicantCategory`, `EmailAddress`, `ProgrammeCode`, `ProgrammeName`, `F4ForeignResults`, `F4EquivalentResults`, `DiplomaName`, `ForeignDiplomaResults`, `DiplomaEquivalenceResults`, `EquivalenceDetermination`, `AdmissionCriteria`, `AdmissionStatus` | `SecondName`, `OtherQualifications` |
