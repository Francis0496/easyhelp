<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use EasyHelp\Core\Database;
$failures = [];
$passes = 0;

$assert = static function (bool $condition, string $message) use (&$failures, &$passes): void {
    if ($condition) {
        $passes++;
        echo "[PASS] {$message}\n";
        return;
    }

    $failures[] = $message;
    echo "[FAIL] {$message}\n";
};

try {
    $pdo = Database::connection();
} catch (Throwable $exception) {
    fwrite(STDERR, "[SKIP] Database unavailable: start MariaDB and install schema.sql and seed.sql.\n");
    exit(2);
}

$tableCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE'"
)->fetchColumn();
$assert($tableCount === 46, 'Schema contains 46 base tables including MFA and recovery codes');

$invalidTables = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.tables
     WHERE table_schema = DATABASE()
       AND (engine <> 'InnoDB' OR table_collation <> 'utf8mb4_unicode_ci')"
)->fetchColumn();
$assert($invalidTables === 0, 'All tables use InnoDB and utf8mb4_unicode_ci');

$foreignKeyCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM information_schema.referential_constraints
     WHERE constraint_schema = DATABASE()"
)->fetchColumn();
$assert($foreignKeyCount >= 60, 'Schema contains expected foreign-key coverage');

$assert((int) $pdo->query('SELECT COUNT(*) FROM districts')->fetchColumn() === 5, 'Five sample districts installed');
$assert((int) $pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn() === 7, 'Seven system roles installed');
$assert((int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn() === 37, 'Thirty-seven permissions installed');
$assert((int) $pdo->query('SELECT COUNT(*) FROM api_scopes')->fetchColumn() === 6, 'Six API scopes installed');

$seedSql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/seed.sql');
foreach (['citizens', 'birth_records', 'death_records', 'certificates', 'api_clients', 'api_tokens'] as $table) {
    $containsInsert = preg_match('/INSERT\s+(?:IGNORE\s+)?INTO\s+`?' . preg_quote($table, '/') . '`?/i', $seedSql) === 1;
    $assert(!$containsInsert, "No sensitive demonstration rows seeded in {$table}");
}

$pdo->beginTransaction();

try {
    $pdo->exec(
        "INSERT INTO districts (code, name, province)
         VALUES ('WUR', 'Duplicate District Test', 'Test Province')"
    );
    $assert(false, 'Duplicate district code is rejected');
} catch (Throwable) {
    $assert(true, 'Duplicate district code is rejected');
} finally {
    $pdo->rollBack();
}

$pdo->beginTransaction();

try {
    $pdo->exec(
        "INSERT INTO chiefdoms (district_id, code, name)
         VALUES (65535, 'INVALID-FK', 'Invalid Foreign Key Test')"
    );
    $assert(false, 'Invalid foreign key is rejected');
} catch (Throwable) {
    $assert(true, 'Invalid foreign key is rejected');
} finally {
    $pdo->rollBack();
}

echo sprintf("\n%d passed, %d failed.\n", $passes, count($failures));
exit($failures === [] ? 0 : 1);
