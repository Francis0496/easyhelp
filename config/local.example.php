<?php
declare(strict_types=1);

// Copy to config/local.php for machine-specific overrides. local.php is ignored by Git.
return [
    'app'=>[
        'environment'=>'development',
        'debug'=>false,
        'url'=>'http://localhost/easyhelp',
    ],
    'database'=>[
        'host'=>'127.0.0.1',
        'port'=>3306,
        'name'=>'easyhelp_db',
        'username'=>'root',
        'password'=>'',
    ],
    'security'=>[
        'audit_hash_key'=>'replace-with-at-least-32-random-characters',
        'certificate_token_key'=>'replace-with-an-independent-32-character-key',
        'cookie_secure'=>false,
    ],
];
