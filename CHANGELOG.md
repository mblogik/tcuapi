# Changelog

## 4.1.0 — Stop imposing an invented programme/institution code format

### Fixed
- **Valid programme and institution codes were rejected before being sent.**
  The client enforced a code shape the specification never states. Spec v4.6
  gives ProgrammeCode a column width and the note "programme code per the TCU
  Guide Book" — it defines no pattern, because the codes are whatever TCU
  published for that institution.

  Five different invented rules were in force:

  | Location | Rule | Rejected |
  |---|---|---|
  | `AdmissionResource::getAdmitted()` | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `DashboardResource::populate()` | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `ApplicantResource` SelectedProgrammes | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `ValidationHelper::validateProgrammeCode()` | `^[A-Z0-9]{3,10}$` | lowercase, >10 chars |
  | `SubmitProgrammeRequest` | `^[A-Z0-9]{4,10}$` | 3-char codes, >10 chars |

  All five now defer to `ValidationHelper::validateProgrammeCode()`, which
  accepts any non-empty alphanumeric string with no length ceiling and no
  fixed letter/digit shape. Codes conventionally read as letters followed by
  digits, but that is a convention rather than a rule and is not enforced.
  Genuinely malformed input — empty, embedded spaces, punctuation — is still
  rejected.

  `validateInstitutionCode()` is loosened identically.

## 4.0.0 — Remove the fabricated surface; green test suite

Completes the v3.0.0 clean-up by deleting the endpoints that do not exist, and
fixes every defect the now-runnable test suite exposed. The suite passes with no
failures, errors or deprecations for the first time.

### Removed (breaking)
These classes posted to paths that do not exist at `api.tcu.go.tz`, and each
called `ValidationHelper` instance methods that were never defined — so every
method raised `Error: Call to undefined method` before a request was built.
Nothing working is lost.

- `PostgraduateResource`, `ForeignApplicantResource`, `StaffResource`,
  `NonDegreeResource`, `GraduateResource`, `EnrollmentResource`,
  `VerificationResource`, and their accessors on `TCUAPIClient`
  (`postgraduate()`, `foreignApplicants()`, `staff()`, `nonDegree()`,
  `graduates()`, `enrollment()`, `verification()`)
- `DashboardResource::getStats()`, `getAdmissionSummary()`, `getEnrollmentStats()`
- `TransferResource::cancelTransfer()`, `getTransferHistory()`
- The 161 tests covering them, and `examples/Session7_ForeignApplicants_Usage.php`

Use the spec-backed equivalents on `ApplicantResource` and `AdmissionResource`;
`Support\EndpointSpec` lists all 35.

### Fixed
- **The applicant's first name was never sent on 3.3 or 3.6.** Both payload
  builders omitted it despite the spec marking it mandatory on both endpoints —
  so every programme submission and resubmission reached TCU without a name.
  It is now emitted with the casing each endpoint documents (`firstname` for
  3.3, `Firstname` for 3.6) and read from whichever spelling the caller used.
- **Database logging fatalled on every driver.** `DatabaseLogger` read
  `DatabaseConfig::getConnectionTimeout()`, which did not exist, so enabling it
  threw `Call to undefined method` before connecting. The accessor now exists
  and is configurable via `connection_timeout`.
- **SQLite logging was unreachable.** `DatabaseConfig` modelled sqlite and
  composer.json suggests `ext-pdo_sqlite` "for SQLite database logging
  support", but the DSN builder had no sqlite case and rejected the driver.
- `DatabaseConfig::$port` was typed `int` while sqlite legitimately has none,
  so constructing a sqlite config threw a `TypeError` — despite the surrounding
  code already branching on null.
- `ValidationException::getMessage()` now names the fields that failed. It
  previously returned a bare "Validation failed" with the detail reachable only
  through `getErrors()`, so callers that log the message — including the
  CampusMaster submission job — recorded nothing actionable.
- `CheckStatusRequest` declared `form_four_index_number` unconditionally
  required, contradicting its own "either/or" rule and making its own
  `forMultipleApplicants()` factory impossible to validate.
- `AddApplicantRequest` did the same, so `forForeignApplicant()` produced an
  object that could never validate — foreign applicants have no Tanzanian index
  number. The requirement is now nationality-dependent, and date of birth is
  validated when supplied.
- `Programme::validate()` guarded the capacity check on truthiness, so the one
  invalid non-negative value — `0` — skipped its own validation.
- Passing a non-array to `add()` / `submitProgrammeChoices()` / `resubmit()`
  now raises a `ValidationException` naming the problem instead of a `TypeError`
  from inside the resource.

### Note on the test suite
Roughly 295 of the previous 511 tests asserted an API that was never built —
`getClient()`, `getBaseEndpoint()`, `checkStatusMultiple()`, applicant
`get`/`getAll`/`update`/`delete`, demographic accessors on a response TCU
returns three fields for, passport and guardian fields absent from the spec.
Those were rewritten against the real contract rather than deleted wholesale,
and several exposed the genuine defects listed above.

## 3.0.0 — Alignment with spec v4.6 (July 2026)

Brings the client in line with "API Specification Documentation for Integrated
Admission System v4.6 (July 2026)". Several changes are breaking, but every one
of them replaces behaviour that could not have worked against the live API.

### Added
- `ApplicantResource::submitPostgraduateTransfers()` — spec 3.30, new in v4.6.
- `ApplicantResource::getPostgraduateTransferStatus()` — spec 3.31, new in v4.6.
- `Support\EndpointSpec` — machine-readable transcription of all 35 endpoints
  with their mandatory and optional request fields. Every request is now checked
  against it before being sent, so a missing field fails locally with its name
  instead of costing a round-trip for a `211 MANDATORY PARAMETERS` reply.
- `tests/Integration/SpecConformanceTest` — asserts the XML that actually leaves
  the client, and that all 35 endpoints are reachable through a client method.

### Fixed
- **Every bulk submission raised `TypeError: htmlspecialchars(): Argument #1
  must be of type string, array given`.** Fourteen methods wrapped their record
  list in a collection element (`['students' => [...]]`) instead of emitting one
  `<RequestParameters>` block per record. No bulk submit could complete.
- The download-by-programme endpoints sent `<programme_code>`; the spec defines
  `<ProgrammeCode>`.
- Several endpoints sent an `<operation>` element that appears nowhere in the
  specification. Removed.
- `TransferResource::getInternalTransferStatus()` and
  `getInterInstitutionalTransferStatus()` posted to `/transfers/*`, a path
  prefix that does not exist. They now use `/applicants/*` per 3.20 and 3.21.
- `ApplicantResource::add()`, `submitProgrammeChoices()` and `resubmit()` decided
  "one record or many" by testing for an `f4indexno` key, so a single record that
  omitted it was walked as if it were a list. They now use `array_is_list()`.
- A nested array in a request parameter now raises an explanatory
  `TCUAPIException` instead of a `TypeError` from inside the XML builder.
- The test suite could not run at all: `composer.json` declared no `autoload-dev`,
  so `Tests\TestCase` never autoloaded and PHPUnit aborted before executing a
  single test. Two data providers were also non-static (a PHPUnit 10+ error).

### Changed (breaking)
- `AdmissionResource::requestConfirmationCode()` now takes
  `(string $f4indexno, string $mobileNumber, string $emailAddress)`. Spec 3.12
  makes all three mandatory — TCU sends the code by both SMS and email.
- `AdmissionResource::restoreCancelledAdmission()` now takes
  `(string $f4indexno, string $programmeCode)`. It previously sent a free-text
  reason where the spec expects the programme code.
- `AdmissionResource::reject()` still accepts a `$reason` for local logging but
  no longer transmits it; spec 3.13 defines only `f4indexno`.
- `TransferResource::submitSingleInternalTransfer()` and
  `submitSingleInterInstitutionalTransfer()` now take the spec's six fields
  (`f4indexno`, `f6indexno`, `FirstName`, `Gender`, previous and current
  programme codes) instead of invented `from_*`/`to_*`/`reason` fields.
- `DashboardResource::requestConfirmationCode()` / `reject()` forward to
  `AdmissionResource` so both paths build the same payload.

### Deprecated
The following are fabricated: their URLs do not exist at `api.tcu.go.tz`, and
they call `ValidationHelper` instance methods that were never defined, so they
raise `Error: Call to undefined method` before a request is built. They are
retained so existing references keep resolving, and each now carries a
class-level note naming its real replacement.

- `PostgraduateResource`, `ForeignApplicantResource`, `StaffResource`,
  `NonDegreeResource`, `GraduateResource`, `EnrollmentResource`,
  `VerificationResource`
- `DashboardResource::getStats()`, `getAdmissionSummary()`, `getEnrollmentStats()`
- `TransferResource::cancelTransfer()`, `getTransferHistory()`

### Known issues
- `Xml\RequestBuilder` builds a SOAP envelope that TCU does not accept. It is
  unused — `TCUAPIClient::generateXMLRequest()` builds the real payload — and is
  left untouched pending removal.
- Sections 3 and 4 of the source specification disagree on the URLs for 3.12 and
  3.13 (`/admission/*` vs `/dashboard/*`). This client follows Section 3, which
  is the one carrying full request/response detail. Confirm with TCU
  (es@tcu.go.tz / ict@tcu.go.tz) before relying on either.
# Changelog

## 4.1.0 — Stop imposing an invented programme/institution code format

### Fixed
- **Valid programme and institution codes were rejected before being sent.**
  The client enforced a code shape the specification never states. Spec v4.6
  gives ProgrammeCode a column width and the note "programme code per the TCU
  Guide Book" — it defines no pattern, because the codes are whatever TCU
  published for that institution.

  Five different invented rules were in force:

  | Location | Rule | Rejected |
  |---|---|---|
  | `AdmissionResource::getAdmitted()` | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `DashboardResource::populate()` | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `ApplicantResource` SelectedProgrammes | `^[A-Z]{2}[0-9]{3}$` | `UDZ001`, `PMS0012` |
  | `ValidationHelper::validateProgrammeCode()` | `^[A-Z0-9]{3,10}$` | lowercase, >10 chars |
  | `SubmitProgrammeRequest` | `^[A-Z0-9]{4,10}$` | 3-char codes, >10 chars |

  All five now defer to `ValidationHelper::validateProgrammeCode()`, which
  accepts any non-empty alphanumeric string with no length ceiling and no
  fixed letter/digit shape. Codes conventionally read as letters followed by
  digits, but that is a convention rather than a rule and is not enforced.
  Genuinely malformed input — empty, embedded spaces, punctuation — is still
  rejected.

  `validateInstitutionCode()` is loosened identically.

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.0] - 2025-01-09

### 🎉 Major Release - Laravel 12 Support & Structured Response Objects

### Added
- **Structured Response Objects**: All API endpoints now return typed objects with IDE support
  - `CheckStatusTcuResponse` - Applicant status with helper methods
  - `AdmittedApplicantTcuResponse` - Admitted applicant data with formatting
  - `ConfirmAdmissionTcuResponse` - Admission confirmation tracking
  - `DashboardPopulateTcuResponse` - Dashboard statistics with analysis
  - `SubmitProgrammeTcuResponse` - Programme submission with status
- **Multi-Database Support**: Full compatibility with MySQL, PostgreSQL, and SQLite
- **Laravel 12 Ready**: Compatible with Laravel 10, 11, and 12
- **Enhanced Developer Experience**: Full IDE autocompletion and type safety
- **Docker Integration**: Docker Compose examples for MySQL and PostgreSQL
- **Comprehensive Documentation**: Multi-database configuration examples
- **GitHub Actions**: CI/CD workflows for testing and automated releases
- **Packagist Auto-Update**: Automatic package publishing via GitHub webhooks

### Changed
- Updated `illuminate/database` to support `^10.0|^11.0|^12.0`
- Updated `symfony/cache` to support `^6.0|^7.0`
- Updated `phpunit/phpunit` to support `^9.0|^10.0|^11.0`
- Database configuration enhanced with driver-specific optimizations
- Migration files updated for cross-database compatibility
- README.md completely restructured with comprehensive examples

### Fixed
- Database migrations now use standardized `timestamps()` method
- PostgreSQL compatibility issues resolved
- Cross-database charset and collation handling
- Confirmation code validation made more flexible for TCU requirements

### Breaking Changes
- **API Return Types**: All resource methods now return structured objects instead of raw arrays
  - `checkStatus()` returns `CheckStatusTcuResponse` or `CheckStatusTcuResponse[]`
  - `getAdmitted()` returns `AdmittedApplicantTcuResponse[]`
  - `confirm()` returns `ConfirmAdmissionTcuResponse`
  - `populate()` returns `DashboardPopulateTcuResponse`
- **Database Configuration**: Updated structure for multi-driver support
- **Migration Format**: Timestamp columns now use Laravel's standard `timestamps()` method

### Migration Guide from v1.x to v2.x

#### 1. Update Response Object Usage
```php
// OLD (v1.x)
$response = $client->applicants()->checkStatus('S1001/0012/2018');
if ($response['StatusCode'] == 200) {
    echo $response['StatusDescription'];
}

// NEW (v2.x)
$response = $client->applicants()->checkStatus('S1001/0012/2018');
if ($response->isSuccess()) {
    echo $response->getCurrentState();
}
```

#### 2. Update Database Configuration
```php
// OLD (v1.x)
'database' => [
    'host' => 'localhost',
    'database' => 'tcu_logs',
    'username' => 'root',
    'password' => 'password'
]

// NEW (v2.x)
'database_config' => [
    'driver' => 'mysql',
    'host' => 'localhost',
    'database' => 'tcu_logs',
    'username' => 'root',
    'password' => 'password',
    'charset' => 'utf8mb4'
]
```

#### 3. Re-run Migrations
```bash
# Rollback existing migrations
composer run migrate:rollback

# Run updated migrations
composer run migrate
```

### Security
- Enhanced input validation for all endpoints
- Secure database connection handling
- Proper SQL injection prevention across all database drivers

## [1.0.0] - 2025-01-09

### Added
- Initial release of TCU API Client
- Basic API endpoint support for applicant management
- MySQL database logging support
- Configuration management system
- Validation helpers for TCU data formats
- XML request/response handling
- Authentication with UsernameToken
- Comprehensive error handling
- Database migration system
- Basic documentation and examples

### Features
- Applicant status checking
- Applicant registration
- Programme submission
- Admission confirmation
- Dashboard statistics
- Transfer management
- Verification processes
- Enrollment tracking
- Graduate management
- Staff operations
- Foreign applicant support

[Unreleased]: https://github.com/mblogik/tcuapi/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/mblogik/tcuapi/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/mblogik/tcuapi/releases/tag/v1.0.0