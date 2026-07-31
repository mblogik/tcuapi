<?php

/**
 * TCU API Client - Validation Helper Utilities
 * 
 * This file contains utility functions for data validation, format checking,
 * and input sanitization. It provides helper methods for common validation
 * operations used throughout the TCU API client.
 * 
 * @package    MBLogik\TCUAPIClient\Utils
 * @author     Ombeni Aidani <developer@mblogik.com>
 * @company    MBLogik
 * @date       2025-01-09
 * @version    1.0.0
 * @license    MIT
 * 
 * @purpose    Validation utility functions for data integrity and format checking
 */

namespace MBLogik\TCUAPIClient\Utils;

class ValidationHelper
{
    /**
     * A NECTA sitting index: S1001/0012/2018 (centre / candidate / sitting year).
     */
    public const NECTA_SITTING_INDEX = '/^[A-Z][0-9]{4}\/[0-9]{4}\/[0-9]{4}$/';

    /**
     * A NECTA equivalence determination: EQ2023002158/2019 — "EQ", a ten-digit
     * determination number, then the year the candidate completed the level
     * being equated (NOT the year the determination was issued).
     *
     * Applicants who entered on an equivalence certificate hold one of these
     * instead of a sitting index. Rejecting it made checkStatus() throw before
     * any request was sent, which callers record as a failed check — so those
     * candidates were permanently unverifiable rather than merely unverified.
     */
    public const NECTA_EQUIVALENCE_INDEX = '/^EQ[0-9]{10}\/(19|20)[0-9]{2}$/';

    /**
     * A NACTVET Award Verification Number, as carried in f6indexno for a
     * diploma candidate.
     *
     * Bounded by length rather than shaped: NACTVET's format is theirs to
     * change, and encoding today's digit layout would reject valid awards the
     * day they change it.
     *
     * Two exclusions keep it from swallowing NECTA values that happen to fit
     * the length. Separators are disallowed, so a truncated sitting index
     * (S0526/0016/202) cannot pass; and the EQ prefix is disallowed, because it
     * is a claimed NECTA equivalence prefix — without this, a malformed
     * equivalence number like EQ2021004715 validates as an award and reaches
     * TCU under the wrong identity.
     */
    public const NACTVET_AWARD = '/^(?!EQ)[A-Z0-9]{12,25}$/';

    /**
     * Validate Form 4 Index Number format
     *
     * Accepts a sitting index (S1001/0012/2018) or an equivalence determination
     * (EQ2023002158/2019); both identify a candidate to TCU.
     */
    public static function validateF4IndexNo(string $f4indexno): bool
    {
        return self::isNectaSitting($f4indexno) || self::isNectaEquivalence($f4indexno);
    }
    
    /**
     * Validate Form 6 Index Number format
     *
     * Accepts an ACSEE sitting index, an equivalence determination, or — for a
     * diploma candidate — a NACTVET Award Verification Number, which TCU carries
     * in this field.
     */
    public static function validateF6IndexNo(string $f6indexno): bool
    {
        return self::isNectaSitting($f6indexno)
            || self::isNectaEquivalence($f6indexno)
            || self::isNactvetAward($f6indexno);
    }

    /**
     * Whether this looks like a NACTVET award reference — the form f6indexno
     * takes for a diploma candidate.
     */
    public static function isNactvetAward(string $value): bool
    {
        return preg_match(self::NACTVET_AWARD, $value) === 1;
    }

    /**
     * Whether this is a sitting index specifically, for callers that need to
     * tell the two apart rather than merely accept either.
     */
    public static function isNectaSitting(string $indexNo): bool
    {
        return preg_match(self::NECTA_SITTING_INDEX, $indexNo) === 1;
    }

    public static function isNectaEquivalence(string $indexNo): bool
    {
        return preg_match(self::NECTA_EQUIVALENCE_INDEX, $indexNo) === 1;
    }
    
    /**
     * Validate AVN (Award Verification Number) format
     *
     * Length-bounded rather than shaped, and consistent with what f6indexno
     * accepts for a diploma candidate. The previous pattern
     * (^AVN[0-9]{6,10}$, 9-13 characters) asserted a digit layout the SDK never
     * verified against a specification, and contradicted the accepted length.
     */
    public static function validateAVN(string $avn): bool
    {
        return self::isNactvetAward($avn);
    }
    
    /**
     * Validate gender
     */
    public static function validateGender(string $gender): bool
    {
        return in_array(strtoupper($gender), ['M', 'F']);
    }
    
    /**
     * Validate email format
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate phone number format (Tanzanian)
     */
    public static function validatePhoneNumber(string $phone): bool
    {
        // Accept formats: +255xxxxxxxxx, 0xxxxxxxxx, or xxxxxxxxx
        return preg_match('/^(\+255|0)?[67][0-9]{8}$/', $phone) === 1;
    }
    
    /**
     * Validate year format
     */
    public static function validateYear(int $year): bool
    {
        $currentYear = (int)date('Y');
        return $year >= 1900 && $year <= ($currentYear + 10);
    }
    
    /**
     * Validate programme code format.
     *
     * Alphanumeric, non-empty, no length ceiling and no fixed letter/digit
     * shape. The specification defines NO pattern for this field — it states a
     * column width and says "programme code per the TCU Guide Book", so the
     * codes are whatever TCU published for the institution. Earlier revisions
     * enforced invented shapes (`^[A-Z]{2}[0-9]{3}$` in three resources,
     * `^[A-Z0-9]{3,10}$` here, `^[A-Z0-9]{4,10}$` in SubmitProgrammeRequest)
     * which rejected perfectly valid real codes before they were ever sent:
     * UDZ001 and PMS0012 both fail the two-letters-three-digits rule, and the
     * latter also exceeds a five-character cap.
     *
     * Codes typically read as letters followed by digits, but that is a
     * convention rather than a rule, so it is not enforced — a client-side
     * guess about someone else's coding scheme costs real submissions and
     * buys nothing TCU will not tell us itself.
     */
    public static function validateProgrammeCode(string $programmeCode): bool
    {
        return preg_match('/^[A-Za-z0-9]+$/', $programmeCode) === 1;
    }

    /**
     * Validate institution code format.
     *
     * Same reasoning as validateProgrammeCode(): alphanumeric and non-empty,
     * with no imposed length or shape.
     */
    public static function validateInstitutionCode(string $institutionCode): bool
    {
        return preg_match('/^[A-Za-z0-9]+$/', $institutionCode) === 1;
    }
    
    /**
     * Validate priority number
     */
    public static function validatePriority(int $priority): bool
    {
        return $priority >= 1 && $priority <= 10;
    }
    
    /**
     * Validate nationality
     */
    public static function validateNationality(string $nationality): bool
    {
        $validNationalities = [
            'Tanzanian', 'Kenyan', 'Ugandan', 'Rwandan', 'Burundian',
            'Congolese', 'Sudanese', 'Ethiopian', 'Somalian', 'Other'
        ];
        
        return in_array($nationality, $validNationalities);
    }
    
    /**
     * Validate applicant category
     */
    public static function validateApplicantCategory(string $category): bool
    {
        $validCategories = [
            'Government', 'Private', 'Foreign', 'Special'
        ];
        
        return in_array($category, $validCategories);
    }
    
    /**
     * Validate names (first, middle, surname)
     */
    public static function validateName(string $name): bool
    {
        return preg_match('/^[a-zA-Z\s\'-]{2,50}$/', $name) === 1;
    }
    
    /**
     * Validate confirmation code
     */
    public static function validateConfirmationCode(string $code): bool
    {
        return preg_match('/^[A-Z0-9]{6,12}$/', $code) === 1;
    }
    
    /**
     * Validate date format (YYYY-MM-DD)
     */
    public static function validateDate(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 && 
               strtotime($date) !== false;
    }
    
    /**
     * Validate boolean value
     */
    public static function validateBoolean($value): bool
    {
        return is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false']);
    }
    
    /**
     * Validate numeric value
     */
    public static function validateNumeric($value): bool
    {
        return is_numeric($value);
    }
    
    /**
     * Validate array is not empty
     */
    public static function validateNonEmptyArray(array $array): bool
    {
        return !empty($array);
    }
    
    /**
     * Validate string is not empty
     */
    public static function validateNonEmptyString(string $string): bool
    {
        return !empty(trim($string));
    }
    
    /**
     * Validate string length
     */
    public static function validateStringLength(string $string, int $minLength, int $maxLength): bool
    {
        $length = strlen($string);
        return $length >= $minLength && $length <= $maxLength;
    }
    
    /**
     * Validate required fields are present
     */
    public static function validateRequiredFields(array $data, array $requiredFields): array
    {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[] = "Required field '{$field}' is missing or empty";
            }
        }
        
        return $errors;
    }
    
    /**
     * Sanitize input string
     */
    public static function sanitizeString(string $input): string
    {
        return trim(htmlspecialchars($input, ENT_QUOTES, 'UTF-8'));
    }
    
    /**
     * Sanitize phone number
     */
    public static function sanitizePhoneNumber(string $phone): string
    {
        // Remove non-numeric characters except +
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        // Convert to standard format
        if (str_starts_with($phone, '0')) {
            $phone = '+255' . substr($phone, 1);
        } elseif (!str_starts_with($phone, '+')) {
            $phone = '+255' . $phone;
        }
        
        return $phone;
    }
    
    /**
     * Sanitize email
     */
    public static function sanitizeEmail(string $email): string
    {
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    }
    
    /**
     * Validate and sanitize applicant data
     */
    public static function validateApplicantData(array $data): array
    {
        $errors = [];
        
        // Required fields validation
        $requiredFields = ['firstname', 'middlename', 'surname'];
        $errors = array_merge($errors, self::validateRequiredFields($data, $requiredFields));
        
        // Name validation
        foreach (['firstname', 'middlename', 'surname'] as $field) {
            if (isset($data[$field]) && !self::validateName($data[$field])) {
                $errors[] = "Invalid {$field} format";
            }
        }
        
        // F4 Index Number validation
        if (isset($data['f4indexno']) && !empty($data['f4indexno'])) {
            if (!self::validateF4IndexNo($data['f4indexno'])) {
                $errors[] = 'Invalid F4 Index Number format';
            }
        }
        
        // F6 Index Number validation
        if (isset($data['f6indexno']) && !empty($data['f6indexno'])) {
            if (!self::validateF6IndexNo($data['f6indexno'])) {
                $errors[] = 'Invalid F6 Index Number format';
            }
        }
        
        // Gender validation
        if (isset($data['gender']) && !self::validateGender($data['gender'])) {
            $errors[] = 'Invalid gender format';
        }
        
        // Email validation
        if (isset($data['email']) && !empty($data['email'])) {
            if (!self::validateEmail($data['email'])) {
                $errors[] = 'Invalid email format';
            }
        }
        
        // Phone validation
        if (isset($data['phone']) && !empty($data['phone'])) {
            if (!self::validatePhoneNumber($data['phone'])) {
                $errors[] = 'Invalid phone number format';
            }
        }
        
        // Year validation
        if (isset($data['year']) && !self::validateYear($data['year'])) {
            $errors[] = 'Invalid year';
        }
        
        // Nationality validation
        if (isset($data['nationality']) && !self::validateNationality($data['nationality'])) {
            $errors[] = 'Invalid nationality';
        }
        
        // Category validation
        if (isset($data['applicant_category']) && !self::validateApplicantCategory($data['applicant_category'])) {
            $errors[] = 'Invalid applicant category';
        }
        
        return $errors;
    }
    
    /**
     * Validate programme data
     */
    public static function validateProgrammeData(array $data): array
    {
        $errors = [];
        
        // Required fields validation
        $requiredFields = ['programme_code', 'priority'];
        $errors = array_merge($errors, self::validateRequiredFields($data, $requiredFields));
        
        // Programme code validation
        if (isset($data['programme_code']) && !self::validateProgrammeCode($data['programme_code'])) {
            $errors[] = 'Invalid programme code format';
        }
        
        // Priority validation
        if (isset($data['priority']) && !self::validatePriority($data['priority'])) {
            $errors[] = 'Invalid priority value';
        }
        
        return $errors;
    }
    
    /**
     * Convert value to boolean
     */
    public static function toBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        
        if (is_string($value)) {
            return in_array(strtolower($value), ['true', '1', 'yes', 'on']);
        }
        
        return (bool)$value;
    }
    
    /**
     * Convert value to integer
     */
    public static function toInteger($value): int
    {
        return (int)$value;
    }
    
    /**
     * Convert value to float
     */
    public static function toFloat($value): float
    {
        return (float)$value;
    }
}