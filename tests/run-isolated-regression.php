<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
// Legacy suites contain broad cleanup queries. Never run them on the working database.
if (is_file(dirname(__DIR__) . '/config/local.php')) {
    fwrite(STDERR, "Refusing isolated subprocess tests while local.php can override database configuration.\n");
    exit(2);
}
require __DIR__ . '/Support/isolated_database.php';
putenv('EASYHELP_DB_NAME=' . $testDatabase);
$run = static function (string $file): int {
    $process = proc_open([PHP_BINARY, $file], [0=>['pipe','r'],1=>STDOUT,2=>STDERR], $pipes, EASYHELP_ROOT);
    if (!is_resource($process)) throw new RuntimeException('Could not start test process.');
    fclose($pipes[0]);
    return proc_close($process);
};
if ($run(EASYHELP_ROOT . '/database/seed_development_users.php') !== 0) exit(1);
$failures = [];
$files = [__DIR__ . '/run.php'];
foreach (['Integration', 'Security', 'Documentation', 'Release'] as $directory) {
    foreach (glob(__DIR__ . '/' . $directory . '/*_test.php') as $file) {
        if (basename($file) !== 'certificate_request_workflow_test.php') $files[] = $file;
    }
}
foreach ($files as $file) {
    echo "\nSuite: " . basename($file) . "\n";
    if ($run($file) !== 0) $failures[] = basename($file);
}
echo "\n" . (count($files) - count($failures)) . '/' . count($files) . " suites passed.\n";
if ($failures) echo 'Failed suites: ' . implode(', ', $failures) . "\n";
exit($failures ? 1 : 0);
