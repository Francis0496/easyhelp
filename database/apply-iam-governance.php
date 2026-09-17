<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';

$pdo = \EasyHelp\Core\Database::connection();
$pdo->exec(file_get_contents(__DIR__ . '/migrations/005_iam_requests_access_reviews.sql'));
echo "IAM governance migration applied (iam_requests + access_reviews).\n";
