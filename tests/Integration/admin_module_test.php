<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\AdminService;
use EasyHelp\Validators\AdminValidator;

$pdo=Database::connection();$service=new AdminService();$pass=0;$fail=0;
$test=function(string $name,callable $fn)use(&$pass,&$fail){try{$fn();$pass++;echo"[PASS] {$name}\n";}catch(Throwable $e){$fail++;echo"[FAIL] {$name}: {$e->getMessage()}\n";}};
$assert=function(bool $v,string $m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$actor=(int)$pdo->query("SELECT id FROM users WHERE username='super.admin'")->fetchColumn();
$role=(int)$pdo->query("SELECT id FROM roles WHERE name='public_user'")->fetchColumn();
$username='phase4.test';$pdo->prepare('DELETE FROM users WHERE username=:u')->execute(['u'=>$username]);

$test('Invalid user input is rejected by validator',function()use($assert){
 $errors=AdminValidator::user(['username'=>'x','email'=>'bad','first_name'=>'','last_name'=>'','password'=>'short','role_id'=>0]);
 $assert(count($errors)>=5);
});
$test('Authorized service creates user with hashed password and role',function()use($service,$actor,$role,$pdo,$assert,$username){
 $id=$service->createUser(['username'=>$username,'email'=>'phase4.user@example.test','first_name'=>'Phase','last_name'=>'Four','password'=>'Phase4-Secure-Test!','role_id'=>$role,'institution_id'=>null,'phone'=>null],$actor);
 $row=$pdo->query("SELECT password_hash FROM users WHERE id={$id}")->fetch();
 $assert(password_verify('Phase4-Secure-Test!',$row['password_hash']));
 $assert((int)$pdo->query("SELECT COUNT(*) FROM user_roles WHERE user_id={$id} AND role_id={$role}")->fetchColumn()===1);
});
$test('Duplicate username is rejected',function()use($service,$actor,$role,$assert,$username){
 try{$service->createUser(['username'=>$username,'email'=>'other@example.test','first_name'=>'Phase','last_name'=>'Four','password'=>'Phase4-Secure-Test!','role_id'=>$role,'institution_id'=>null,'phone'=>null],$actor);$assert(false);}
 catch(PDOException){$assert(true);}
});
$test('Account suspension and activation are audited',function()use($service,$actor,$pdo,$assert,$username){
 $id=(int)$pdo->query("SELECT id FROM users WHERE username='{$username}'")->fetchColumn();
 $service->setUserStatus($id,'SUSPENDED',$actor);$assert($pdo->query("SELECT status FROM users WHERE id={$id}")->fetchColumn()==='SUSPENDED');
 $service->setUserStatus($id,'ACTIVE',$actor);$assert($pdo->query("SELECT status FROM users WHERE id={$id}")->fetchColumn()==='ACTIVE');
 $assert((int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type='users' AND entity_identifier='{$id}'")->fetchColumn()>=3);
});
$test('Administrator cannot suspend own account',function()use($service,$actor,$assert){
 try{$service->setUserStatus($actor,'SUSPENDED',$actor);$assert(false);}catch(DomainException){$assert(true);}
});
$id=(int)$pdo->query("SELECT id FROM users WHERE username='{$username}'")->fetchColumn();
$pdo->prepare("DELETE FROM audit_logs WHERE entity_type='users' AND entity_identifier=:id")->execute(['id'=>(string)$id]);
$pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$id]);
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
