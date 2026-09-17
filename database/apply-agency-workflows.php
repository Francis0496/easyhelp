<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use EasyHelp\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$pdo = Database::connection();
$sql = file_get_contents(__DIR__ . '/migrations/007_agency_workflows.sql');

echo "Applying Migration 007: Agency-Specific Verification Workflows...\n";

// Execute statements
$statements = array_filter(array_map('trim', explode(';', $sql)));
foreach ($statements as $stmt) {
    if ($stmt !== '') {
        $pdo->exec($stmt);
    }
}

echo "Migration 007 successfully applied.\n";
