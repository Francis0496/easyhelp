<?php
declare(strict_types=1);
define('EASYHELP_START_SESSION', true);
require dirname(__DIR__, 2) . '/bootstrap.php';

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Database;
use EasyHelp\Services\AuthService;

$passed=0; $failed=0;
$test=function(string $name, callable $run) use (&$passed,&$failed): void {
 try { $run(); $passed++; echo "[PASS] {$name}\n"; }
 catch(Throwable $e){ $failed++; echo "[FAIL] {$name}: {$e->getMessage()}\n"; }
};
$assert=function(bool $value,string $message='Assertion failed'): void { if(!$value) throw new RuntimeException($message); };
$pdo=Database::connection();
$pdo->exec("UPDATE users SET status='ACTIVE',failed_login_count=0,locked_until=NULL WHERE username='district.registrar'");
$auth=new AuthService();

$test('CSRF token is random-sized and verifies',function() use($assert){
 $token=Csrf::token(); $assert(strlen($token)===64); $assert(Csrf::verify($token)); $assert(!Csrf::verify('invalid'));
});
$test('Invalid password is rejected and logged',function() use($auth,$assert,$pdo){
 $assert(!$auth->attempt('district.registrar','wrong-password','127.0.0.1','security-test'));
 $count=(int)$pdo->query("SELECT failed_login_count FROM users WHERE username='district.registrar'")->fetchColumn();
 $assert($count===1);
});
$test('Five failures lock the account',function() use($auth,$assert,$pdo){
 for($i=0;$i<4;$i++) $auth->attempt('district.registrar','wrong-password','127.0.0.1','security-test');
 $row=$pdo->query("SELECT status,locked_until FROM users WHERE username='district.registrar'")->fetch();
 $assert($row['status']==='LOCKED'); $assert($row['locked_until']!==null);
});
$test('Locked account rejects correct password',function() use($auth,$assert){
 $assert(!$auth->attempt('district.registrar','EasyHelp-Demo-2026!','127.0.0.1','security-test'));
});
$test('Expired lock unlocks and permits valid login',function() use($auth,$assert,$pdo){
 $pdo->exec("UPDATE users SET locked_until=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE username='district.registrar'");
 $assert($auth->attempt('district.registrar','EasyHelp-Demo-2026!','127.0.0.1','security-test'));
 $assert(AuthService::check());
});
$test('District registrar has permitted and forbidden capabilities',function() use($assert){
 $assert(AuthService::can('births.create'));
 $assert(!AuthService::can('users.create'));
});
$test('District scope is loaded',function() use($assert){
 $assert(count(AuthService::user()['scopes']['districts'])===1);
});
$test('SQL injection-style identifier does not authenticate',function() use($auth,$assert){
 $assert(!$auth->attempt("' OR 1=1 --",'anything','127.0.0.1','security-test'));
});
$test('Logout invalidates authentication',function() use($auth,$assert){
 $auth->logout(); $assert(!AuthService::check());
});
$pdo->exec("UPDATE users SET status='ACTIVE',failed_login_count=0,locked_until=NULL WHERE username='district.registrar'");
echo "\n{$passed} passed, {$failed} failed.\n";
exit($failed===0?0:1);
