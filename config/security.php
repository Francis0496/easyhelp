<?php

declare(strict_types=1);

return [
    'mfa_key' => getenv('EASYHELP_MFA_KEY') ?: '',
    'mfa_required' => filter_var(getenv('EASYHELP_MFA_REQUIRED') ?: 'false', FILTER_VALIDATE_BOOL),
    'session_name' => 'easyhelp_session',
    'session_lifetime' => 1800,
    'audit_hash_key' => getenv('EASYHELP_AUDIT_HASH_KEY') ?: 'change-this-local-development-audit-key',
    'certificate_token_key' => getenv('EASYHELP_CERTIFICATE_TOKEN_KEY') ?: 'change-this-local-development-certificate-key',
    'cookie_secure' => filter_var(getenv('EASYHELP_COOKIE_SECURE') ?: 'false', FILTER_VALIDATE_BOOL),
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'content_security_policy' => implode('; ', [
        "default-src 'self'",
        "style-src 'self' https://cdn.jsdelivr.net",
        "script-src 'self' https://cdn.jsdelivr.net",
        "img-src 'self' data:",
        "font-src 'self'",
        "connect-src 'self'",
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "form-action 'self'",
    ]),
];
