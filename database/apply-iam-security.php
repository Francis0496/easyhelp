<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/bootstrap.php';
\EasyHelp\Core\Database::connection()->exec(file_get_contents(__DIR__.'/migrations/003_iam_security.sql'));
echo "IAM security migration applied.\n";
