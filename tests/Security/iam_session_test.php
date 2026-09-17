<?php
declare(strict_types=1);
define('EASYHELP_START_SESSION',true);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\{Database,Session};
use EasyHelp\Services\{AuthService,MfaService};
$pdo=Database::connection();$passed=0;$failed=0;
$test=function(string $name,callable $fn)use(&$passed,&$failed){try{if(!$fn())throw new RuntimeException('Assertion failed');$passed++;echo "[PASS] $name\n";}catch(Throwable $e){$failed++;echo "[FAIL] $name: {$e->getMessage()}\n";}};
$pdo->beginTransaction();
try {
 $id=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
 $pdo->prepare('UPDATE users SET status="ACTIVE" WHERE id=?')->execute([$id]);
 Session::put('auth',['user_id'=>$id,'permissions'=>['made.up'],'scopes'=>[]]);
 $test('Current permissions replace cached permissions',fn()=>AuthService::check()&&!AuthService::can('made.up'));
 $pdo->prepare('UPDATE users SET status="SUSPENDED" WHERE id=?')->execute([$id]);
 $test('Suspension invalidates an existing session',fn()=>!AuthService::check());
 $pdo->prepare('UPDATE users SET status="ACTIVE" WHERE id=?')->execute([$id]);
 $pdo->prepare('DELETE FROM user_employment_profiles WHERE user_id=?')->execute([$id]);
 Session::put('auth',['user_id'=>$id,'permissions'=>[],'scopes'=>[]]);
 $test('Staff without employment cannot retain a session',fn()=>!AuthService::check());
 $test('TOTP matches RFC 6238 six-digit test vector',fn()=>MfaService::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',1)==='287082');
} finally {$pdo->rollBack();Session::put('auth',null);}
echo "$passed passed, $failed failed.\n";exit($failed?1:0);
