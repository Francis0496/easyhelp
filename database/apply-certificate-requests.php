<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';

$pdo = \EasyHelp\Core\Database::connection();
$pdo->exec(file_get_contents(__DIR__ . '/migrations/004_certificate_request_workflow.sql'));
$check = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='certificate_requests'
    AND CONSTRAINT_NAME='fk_certificate_requests_certificate'");
if (!(int) $check->fetchColumn()) {
    $pdo->exec('ALTER TABLE certificate_requests ADD CONSTRAINT fk_certificate_requests_certificate
        FOREIGN KEY (certificate_id) REFERENCES certificates(id)');
}
echo "Certificate request workflow migration applied.\n";
