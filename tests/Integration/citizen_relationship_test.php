<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\{CitizenService,PermissionService};
use EasyHelp\Validators\CitizenValidator;

$pdo=Database::connection();$service=new CitizenService();$permissions=new PermissionService();$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$user=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();$district=(int)$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();$scopes=$permissions->scopesForUser($user);$ids=[];
$base=['middle_name'=>'','sex'=>'FEMALE','date_of_birth'=>'2001-05-04','district_id'=>$district,'chiefdom_id'=>'','town_id'=>'','nationality'=>'Sierra Leonean','marital_status'=>'SINGLE','occupation'=>'Student'];

$test('Citizen validation rejects missing identity data',function()use($assert){$assert(count(CitizenValidator::citizen([]))>=3);});
$test('Scoped citizen profiles are created',function()use($service,$base,$user,$scopes,$assert,&$ids){
 $ids[]=$service->create(array_merge($base,['first_name'=>'Kadie','last_name'=>'PhaseSeven']),$user,$scopes);
 $ids[]=$service->create(array_merge($base,['first_name'=>'Mariama','last_name'=>'ParentDemo','date_of_birth'=>'1978-02-01']),$user,$scopes);
 $ids[]=$service->create(array_merge($base,['first_name'=>'Ibrahim','last_name'=>'SpouseDemo','sex'=>'MALE','date_of_birth'=>'1998-03-02']),$user,$scopes);
 $assert(count($ids)===3);
});
$test('Exact duplicate is blocked',function()use($service,$base,$user,$scopes,$assert){
 try{$service->create(array_merge($base,['first_name'=>'Kadie','last_name'=>'PhaseSeven']),$user,$scopes);$assert(false);}catch(DomainException){$assert(true);}
});
$test('Phonetic duplicate candidates are returned',function()use($service,$assert){
 $matches=$service->candidates('Kady','PhaseSeven','2001-05-04');$assert(count($matches)>=1);
});
$test('Parent and spouse relationships are persisted',function()use($service,&$ids,$user,$scopes,$pdo,$assert){
 $service->addRelationship($ids[0],$ids[1],'PARENT',null,null,$user,$scopes);
 $service->addRelationship($ids[0],$ids[2],'SPOUSE','2025-01-01',null,$user,$scopes);
 $assert((int)$pdo->query("SELECT COUNT(*) FROM citizen_relationships WHERE citizen_id={$ids[0]}")->fetchColumn()===2);
});
$test('Self and duplicate relationships are rejected',function()use($service,&$ids,$user,$scopes,$assert){
 try{$service->addRelationship($ids[0],$ids[0],'PARENT',null,null,$user,$scopes);$assert(false);}catch(DomainException){$assert(true);}
 try{$service->addRelationship($ids[0],$ids[1],'PARENT',null,null,$user,$scopes);$assert(false);}catch(DomainException){$assert(true);}
});
$test('Direct profile scope is enforced',function()use($service,&$ids,$assert){
 try{$service->profile($ids[0],['districts'=>[65535],'health_facilities'=>[],'government_agencies'=>[]]);$assert(false);}catch(DomainException){$assert(true);}
});

if($ids){
 $list=implode(',',array_map('intval',$ids));
 $pdo->exec("DELETE FROM citizen_relationships WHERE citizen_id IN({$list}) OR related_citizen_id IN({$list})");
 $pdo->exec("DELETE FROM audit_logs WHERE entity_type IN('citizens','citizen_relationships') AND entity_identifier IN({$list})");
 $pdo->exec("DELETE FROM citizens WHERE id IN({$list})");
}
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
