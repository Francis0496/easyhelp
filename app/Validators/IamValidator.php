<?php

declare(strict_types=1);

namespace EasyHelp\Validators;

final class IamValidator
{
    public static function department(array $data): array
    {
        return self::named($data, 'name');
    }

    public static function position(array $data): array
    {
        return self::named($data, 'title');
    }

    public static function employment(array $data): array
    {
        $errors = [];
        foreach (['user_id', 'institution_id'] as $field) {
            if ((int) ($data[$field] ?? 0) < 1) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            }
        }
        if (!preg_match('/^[A-Z0-9._-]{2,80}$/i', trim((string) ($data['employee_number'] ?? '')))) {
            $errors[] = 'A valid employee number is required.';
        }
        if (!in_array($data['employment_status'] ?? '', ['ACTIVE', 'SUSPENDED', 'ON_LEAVE', 'TERMINATED'], true)) {
            $errors[] = 'A valid employment status is required.';
        }
        $start = (string) ($data['employment_started_on'] ?? '');
        $end = (string) ($data['employment_ended_on'] ?? '');
        if ($start !== '' && $end !== '' && $end < $start) {
            $errors[] = 'Employment end date cannot precede the start date.';
        }
        return $errors;
    }

    private static function named(array $data, string $nameField): array
    {
        $errors = [];
        if ((int) ($data['institution_id'] ?? 0) < 1) {
            $errors[] = 'Organization is required.';
        }
        if (!preg_match('/^[A-Z0-9-]{2,40}$/', (string) ($data['code'] ?? ''))) {
            $errors[] = 'A valid uppercase code is required.';
        }
        if (mb_strlen(trim((string) ($data[$nameField] ?? ''))) < 2) {
            $errors[] = ucfirst($nameField) . ' is required.';
        }
        return $errors;
    }
}
