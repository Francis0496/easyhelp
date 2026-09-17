<?php
declare(strict_types=1);

namespace EasyHelp\Validators;

final class AgencyVerificationValidator
{
    /**
     * Validates standard certificate verification request.
     */
    public static function validate(array $data): array
    {
        $errors = [];
        if (!preg_match('/^(B|D)CERT-\d{4}-[A-F0-9]{10}$/', strtoupper(trim((string) ($data['certificate_number'] ?? ''))))) {
            $errors[] = 'Enter a valid EasyHelp certificate number.';
        }
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255) {
            $errors[] = 'Purpose must be between 10 and 255 characters.';
        }
        if ((int) ($data['government_agency_id'] ?? 0) < 1) {
            $errors[] = 'Select an assigned government agency.';
        }
        $reference = trim((string) ($data['request_reference'] ?? ''));
        if ($reference !== '' && mb_strlen($reference) > 100) {
            $errors[] = 'Request reference must not exceed 100 characters.';
        }
        return $errors;
    }

    /**
     * Validates Immigration Department lineage/parent-child verification request.
     */
    public static function validateImmigrationLineage(array $data): array
    {
        $errors = [];
        if ((int) ($data['government_agency_id'] ?? 0) < 1) {
            $errors[] = 'Select an assigned government agency.';
        }
        $child = trim((string) ($data['child_identifier'] ?? ''));
        if ($child === '' || mb_strlen($child) < 3 || mb_strlen($child) > 80) {
            $errors[] = 'Child National ID or birth registration reference is required.';
        }
        $parent = trim((string) ($data['parent_identifier'] ?? ''));
        if ($parent === '' || mb_strlen($parent) < 3 || mb_strlen($parent) > 80) {
            $errors[] = 'Parent National ID or registration reference is required.';
        }
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255) {
            $errors[] = 'Purpose must be between 10 and 255 characters.';
        }
        $reference = trim((string) ($data['request_reference'] ?? ''));
        if ($reference !== '' && mb_strlen($reference) > 100) {
            $errors[] = 'Request reference must not exceed 100 characters.';
        }
        return $errors;
    }

    /**
     * Validates Immigration Department birth and age verification request.
     */
    public static function validateImmigrationAge(array $data): array
    {
        $errors = [];
        if ((int) ($data['government_agency_id'] ?? 0) < 1) {
            $errors[] = 'Select an assigned government agency.';
        }
        $regNumber = trim((string) ($data['registration_number'] ?? ''));
        if ($regNumber === '' || mb_strlen($regNumber) < 3 || mb_strlen($regNumber) > 80) {
            $errors[] = 'Registration reference number is required.';
        }
        $claimed = trim((string) ($data['claimed_date_of_birth'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $claimed) || !strtotime($claimed)) {
            $errors[] = 'A valid claimed date of birth (YYYY-MM-DD) is required.';
        }
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255) {
            $errors[] = 'Purpose must be between 10 and 255 characters.';
        }
        $reference = trim((string) ($data['request_reference'] ?? ''));
        if ($reference !== '' && mb_strlen($reference) > 100) {
            $errors[] = 'Request reference must not exceed 100 characters.';
        }
        return $errors;
    }

    /**
     * Validates Police deceased status verification request.
     */
    public static function validatePoliceDeceased(array $data): array
    {
        $errors = [];
        if ((int) ($data['government_agency_id'] ?? 0) < 1) {
            $errors[] = 'Select an assigned government agency.';
        }
        $identifier = trim((string) ($data['identifier'] ?? ''));
        if ($identifier === '' || mb_strlen($identifier) < 3 || mb_strlen($identifier) > 80) {
            $errors[] = 'Citizen National ID or death registration number is required.';
        }
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255) {
            $errors[] = 'Purpose must be between 10 and 255 characters.';
        }
        $reference = trim((string) ($data['request_reference'] ?? ''));
        if ($reference !== '' && mb_strlen($reference) > 100) {
            $errors[] = 'Request reference must not exceed 100 characters.';
        }
        return $errors;
    }

    /**
     * Validates Police age / date of birth confirmation request.
     */
    public static function validatePoliceAge(array $data): array
    {
        $errors = [];
        if ((int) ($data['government_agency_id'] ?? 0) < 1) {
            $errors[] = 'Select an assigned government agency.';
        }
        $identifier = trim((string) ($data['identifier'] ?? ''));
        if ($identifier === '' || mb_strlen($identifier) < 3 || mb_strlen($identifier) > 80) {
            $errors[] = 'Citizen National ID or registration number is required.';
        }
        $claimed = trim((string) ($data['claimed_date_of_birth'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $claimed) || !strtotime($claimed)) {
            $errors[] = 'A valid claimed date of birth (YYYY-MM-DD) is required.';
        }
        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 10 || mb_strlen($purpose) > 255) {
            $errors[] = 'Purpose must be between 10 and 255 characters.';
        }
        $reference = trim((string) ($data['request_reference'] ?? ''));
        if ($reference !== '' && mb_strlen($reference) > 100) {
            $errors[] = 'Request reference must not exceed 100 characters.';
        }
        return $errors;
    }
}
