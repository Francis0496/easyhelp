<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class AdminValidator
{
    public static function user(array $data): array
    {
        $errors=[];
        if (!preg_match('/^[a-z0-9._-]{3,80}$/i',(string)($data['username']??''))) $errors[]='Username must be 3–80 letters, numbers, dots, dashes, or underscores.';
        if (!filter_var($data['email']??'',FILTER_VALIDATE_EMAIL)) $errors[]='A valid email address is required.';
        if (mb_strlen((string)($data['first_name']??''))<2) $errors[]='First name is required.';
        if (mb_strlen((string)($data['last_name']??''))<2) $errors[]='Last name is required.';
        if (strlen((string)($data['password']??''))<12) $errors[]='Password must contain at least 12 characters.';
        if ((int)($data['role_id']??0)<1) $errors[]='A role is required.';
        return $errors;
    }

    public static function named(array $data, bool $requiresCode=true): array
    {
        $errors=[];
        if ($requiresCode && !preg_match('/^[A-Z0-9-]{2,30}$/',(string)($data['code']??''))) $errors[]='A valid uppercase code is required.';
        if (mb_strlen(trim((string)($data['name']??'')))<2) $errors[]='A name is required.';
        return $errors;
    }
}

