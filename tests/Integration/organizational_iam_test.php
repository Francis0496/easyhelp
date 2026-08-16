<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use EasyHelp\Core\Database;
use EasyHelp\Services\AdminService;
use EasyHelp\Services\AuthService;
use EasyHelp\Services\IamService;
use EasyHelp\Validators\IamValidator;

$pdo=Database::connection();$service=new IamService();$pass=0;$fail=0;
$test=function(string$name,callable$fn)use(&$pass,&$fail){try{$fn();$pass++;echo"[PASS] {$name}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$name}: {$e->getMessage()}\n";}};
$assert=function(bool$value,string$message='IAM assertion failed'){if(!$value)throw new RuntimeException($message);};
$actor=(int)$pdo->query("SELECT id FROM users WHERE username='super.admin'")->fetchColumn();
$role=(int)$pdo->query("SELECT id FROM roles WHERE name='government_agency_officer'")->fetchColumn();
$institutions=$pdo->query('SELECT id FROM institutions WHERE status="ACTIVE" ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
if(count($institutions)<2){fwrite(STDERR,"[SKIP] Two active institutions are required.\n");exit(2);}
$org=(int)$institutions[0];$otherOrg=(int)$institutions[1];$username='phase18a.user';
$existing=(int)$pdo->query("SELECT id FROM users WHERE username='{$username}'")->fetchColumn();
if($existing){$pdo->prepare('DELETE FROM audit_logs WHERE entity_identifier=:id AND entity_type="users"')->execute(['id'=>(string)$existing]);$pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$existing]);}

$test('IAM validator rejects incomplete organization data',function()use($assert){$assert(count(IamValidator::department(['institution_id'=>0,'code'=>'x','name'=>'']))>=3);});
$department=$service->createDepartment(['institution_id'=>$org,'code'=>'IAM-TEST','name'=>'IAM Test Department','description'=>'Fictional test department'],$actor);
$test('Department belongs to selected organization',function()use($pdo,$department,$org,$assert){$assert((int)$pdo->query("SELECT institution_id FROM organization_departments WHERE id={$department}")->fetchColumn()===$org);});
$position=$service->createPosition(['institution_id'=>$org,'department_id'=>$department,'code'=>'IAM-OFFICER','title'=>'IAM Test Officer','description'=>'Fictional position'],$actor);
$test('Position belongs to organization department',function()use($pdo,$position,$department,$assert){$assert((int)$pdo->query("SELECT department_id FROM organization_positions WHERE id={$position}")->fetchColumn()===$department);});
$test('Cross-organization department assignment is rejected',function()use($service,$otherOrg,$department,$actor,$assert){try{$service->createPosition(['institution_id'=>$otherOrg,'department_id'=>$department,'code'=>'CROSS-ORG','title'=>'Invalid Cross Organization'],$actor);$assert(false);}catch(DomainException){$assert(true);}});
$user=(new AdminService())->createUser(['username'=>$username,'email'=>'phase18a@example.test','first_name'=>'Phase','last_name'=>'Eighteen','password'=>'Phase18A-Secure-Test!','role_id'=>$role,'institution_id'=>$org,'phone'=>null],$actor);
$employment=['user_id'=>$user,'institution_id'=>$org,'department_id'=>$department,'position_id'=>$position,'supervisor_user_id'=>null,'employee_number'=>'IAM-0001','employment_status'=>'ACTIVE','employment_started_on'=>date('Y-m-d'),'employment_ended_on'=>''];
$service->saveEmployment($employment,$actor);
$test('Individual employment profile is persisted',function()use($pdo,$user,$org,$assert){$row=$pdo->query("SELECT institution_id,employment_status FROM user_employment_profiles WHERE user_id={$user}")->fetch();$assert((int)$row['institution_id']===$org&&$row['employment_status']==='ACTIVE');});
$service->assignOrganizationAdministrator($org,$user,$actor);
$test('Active employee can become organization administrator',function()use($pdo,$user,$org,$assert){$assert((int)$pdo->query("SELECT COUNT(*) FROM organization_administrators WHERE user_id={$user} AND institution_id={$org} AND revoked_at IS NULL")->fetchColumn()===1);});
$test('Self supervision is rejected',function()use($service,$employment,$user,$actor,$assert){$employment['supervisor_user_id']=$user;try{$service->saveEmployment($employment,$actor);$assert(false);}catch(DomainException){$assert(true);}});
$employment['employment_status']='SUSPENDED';$service->saveEmployment($employment,$actor);
$test('Suspended employment suspends the account',function()use($pdo,$user,$assert){$assert($pdo->query("SELECT status FROM users WHERE id={$user}")->fetchColumn()==='SUSPENDED');});
$test('Suspended employee cannot authenticate',function()use($assert){$assert(!(new AuthService())->attempt('phase18a.user','Phase18A-Secure-Test!','127.0.0.1','IAM test'));});
$test('IAM changes create audit evidence',function()use($pdo,$user,$assert){$assert((int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type='users' AND entity_identifier='{$user}' AND event_type LIKE 'IAM_%'")->fetchColumn()>=2);});

$pdo->prepare('DELETE FROM login_attempts WHERE user_id=:id')->execute(['id'=>$user]);
$pdo->prepare('DELETE FROM audit_logs WHERE (entity_type="users" AND entity_identifier=:user) OR (entity_type="organization_positions" AND entity_identifier=:position) OR (entity_type="organization_departments" AND entity_identifier=:department)')->execute(['user'=>(string)$user,'position'=>(string)$position,'department'=>(string)$department]);
$pdo->prepare('DELETE FROM users WHERE id=:id')->execute(['id'=>$user]);
$pdo->prepare('DELETE FROM organization_positions WHERE id=:id')->execute(['id'=>$position]);
$pdo->prepare('DELETE FROM organization_departments WHERE id=:id')->execute(['id'=>$department]);
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
