<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';

$pdo = \EasyHelp\Core\Database::connection();
$pdo->exec(file_get_contents(__DIR__ . '/migrations/006_mfa_recovery_codes.sql'));
echo "MFA recovery codes migration applied (user_mfa_recovery_codes).\n";
