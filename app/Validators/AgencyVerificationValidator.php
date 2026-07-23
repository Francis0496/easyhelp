<?php
declare(strict_types=1);

namespace EasyHelp\Validators;

final class AgencyVerificationValidator
{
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
}
