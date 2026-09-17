<?php
declare(strict_types=1);

// Every suite using this helper gets a newly-created, uniquely named database.
// Never repoint this helper at an existing database.
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__, 2) . '/bootstrap.php';

use EasyHelp\Core\{Config, Database};

$testDatabase = 'easyhelp_test_requests_' . bin2hex(random_bytes(6));
$testConfig = Config::all();
$testServer = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4',
    $testConfig['database']['host'], $testConfig['database']['port']),
    $testConfig['database']['username'], $testConfig['database']['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$testServer->exec('CREATE DATABASE `' . $testDatabase . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
register_shutdown_function(static function () use ($testServer, $testDatabase): void {
    if (preg_match('/^easyhelp_test_requests_[a-f0-9]{12}$/D', $testDatabase)) {
        $testServer->exec('DROP DATABASE `' . $testDatabase . '`');
        echo "Isolated test database removed.\n";
    }
});
$testConfig['database']['name'] = $testDatabase;
Config::load($testConfig);
$pdo = Database::connection();
foreach (['schema.sql', 'seed.sql'] as $testFile) {
    $sql = file_get_contents(EASYHELP_ROOT . '/database/' . $testFile);
    $pdo->exec(str_replace('easyhelp_db', $testDatabase, $sql));
}
$pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/003_iam_security.sql'));
$pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/004_certificate_request_workflow.sql'));
$pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/005_iam_requests_access_reviews.sql'));
$pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/006_mfa_recovery_codes.sql'));
$pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/007_agency_workflows.sql'));
echo "Using isolated database: {$testDatabase}\n";
