<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\BirthService;
use EasyHelp\Services\PermissionService;
use EasyHelp\Validators\BirthValidator;

$pdo=Database::connection();$service=new BirthService();$permissions=new PermissionService();$pass=0;$fail=0;
$test=function(string $name,callable $fn)use(&$pass,&$fail){try{$fn();$pass++;echo"[PASS] {$name}\n";}catch(Throwable $e){$fail++;echo"[FAIL] {$name}: {$e->getMessage()}\n";}};
$assert=function(bool $v,string $m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$facilityUser=(int)$pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();
$districtUser=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
$nationalUser=(int)$pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();
$district=(int)$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$facility=(int)$pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();
$data=['district_id'=>$district,'chiefdom_id'=>'','town_id'=>'','health_facility_id'=>$facility,'child_first_name'=>'Aminata',
 'child_middle_name'=>'Sample','child_last_name'=>'Kamara','child_sex'=>'FEMALE','birth_date'=>'2026-07-20','birth_time'=>'09:15',
 'place_of_birth'=>'EasyHelp Central Hospital Demo','birth_type'=>'SINGLE','mother_first_name'=>'Mariama','mother_last_name'=>'Sample',
 'father_first_name'=>'Abdul','father_last_name'=>'Sample','informant_first_name'=>'Hawa','informant_last_name'=>'Sample',
 'informant_relationship'=>'Aunt','informant_phone'=>'000-000-000','informant_email'=>'hawa@example.test','informant_address'=>'Demo address'];
$notificationId=0;$recordId=0;

$test('Invalid notification input is rejected',function()use($assert){$assert(count(BirthValidator::notification([]))>=4);});
$test('Facility officer creates scoped fictional draft',function()use(&$notificationId,$service,$data,$facilityUser,$permissions,$assert,$pdo){
 $notificationId=$service->createDraft($data,$facilityUser,$permissions->scopesForUser($facilityUser));
 $assert($notificationId>0);$assert($pdo->query("SELECT status FROM birth_notifications WHERE id={$notificationId}")->fetchColumn()==='DRAFT');
});
$test('Out-of-scope facility creation is rejected',function()use($service,$data,$facilityUser,$assert){
 try{$service->createDraft(array_merge($data,['health_facility_id'=>999999]),$facilityUser,['districts'=>[],'health_facilities'=>[1],'government_agencies'=>[]]);$assert(false);}
 catch(DomainException){$assert(true);}
});
$test('Draft submits exactly once',function()use($service,&$notificationId,$facilityUser,$permissions,$assert){
 $service->submit($notificationId,$facilityUser,$permissions->scopesForUser($facilityUser));
 try{$service->submit($notificationId,$facilityUser,$permissions->scopesForUser($facilityUser));$assert(false);}catch(DomainException){$assert(true);}
});
$test('District review creates registration and child',function()use($service,&$notificationId,&$recordId,$districtUser,$permissions,$pdo,$assert){
 $recordId=$service->accept($notificationId,$districtUser,$permissions->scopesForUser($districtUser));
 $row=$pdo->query("SELECT status,child_citizen_id FROM birth_records WHERE id={$recordId}")->fetch();
 $assert($row['status']==='UNDER_REVIEW'&&(int)$row['child_citizen_id']>0);
});
$test('National registrar approves registration',function()use($service,&$recordId,$nationalUser,$pdo,$assert){
 $service->decide($recordId,'approve','Approved after fictional record review.',$nationalUser);
 $assert($pdo->query("SELECT status FROM birth_records WHERE id={$recordId}")->fetchColumn()==='APPROVED');
});
$test('Workflow and audit histories are recorded',function()use($pdo,&$recordId,$assert){
 $assert((int)$pdo->query("SELECT COUNT(*) FROM approval_history WHERE birth_record_id={$recordId}")->fetchColumn()===2);
 $assert((int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type IN('birth_notifications','birth_records')")->fetchColumn()>=4);
});

if($recordId){
 $row=$pdo->query("SELECT child_citizen_id,mother_citizen_id,father_citizen_id,informant_id FROM birth_records WHERE id={$recordId}")->fetch();
 $pdo->exec("DELETE FROM approval_history WHERE birth_record_id={$recordId}");
 $pdo->exec("DELETE FROM birth_records WHERE id={$recordId}");
 $pdo->exec("DELETE FROM birth_notifications WHERE id={$notificationId}");
 $relationshipIds=array_filter([$row['child_citizen_id'],$row['mother_citizen_id'],$row['father_citizen_id']]);
 if($relationshipIds){
  $idList=implode(',',array_map('intval',$relationshipIds));
  $pdo->exec("DELETE FROM citizen_relationships WHERE citizen_id IN({$idList}) OR related_citizen_id IN({$idList})");
 }
 foreach(['child_citizen_id','mother_citizen_id','father_citizen_id'] as $key)if($row[$key])$pdo->exec('DELETE FROM citizens WHERE id='.(int)$row[$key]);
 $pdo->exec('DELETE FROM informants WHERE id='.(int)$row['informant_id']);
 $pdo->exec("DELETE FROM audit_logs WHERE entity_type IN('birth_notifications','birth_records') AND summary LIKE '%Birth %'");
}
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
