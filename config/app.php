<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'EasyHelp',
        'environment' => getenv('EASYHELP_ENV') ?: 'development',
        'debug' => filter_var(getenv('EASYHELP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL),
        'timezone' => 'Africa/Freetown',
        'base_path' => '/easyhelp',
        'url' => getenv('EASYHELP_URL') ?: 'http://localhost/easyhelp',
    ],
    'database' => [
        'driver' => 'mysql',
        'host' => getenv('EASYHELP_DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('EASYHELP_DB_PORT') ?: 3306),
        'name' => getenv('EASYHELP_DB_NAME') ?: 'easyhelp_db',
        'username' => getenv('EASYHELP_DB_USER') ?: 'root',
        'password' => getenv('EASYHELP_DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
        'connect_timeout' => 3,
    ],
    'security' => require __DIR__ . '/security.php',
    'paths' => [
        'root' => dirname(__DIR__),
        'views' => dirname(__DIR__) . '/views',
        'logs' => dirname(__DIR__) . '/storage/logs',
        'sessions' => dirname(__DIR__) . '/storage/sessions',
    ],
];

