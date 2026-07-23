<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\{DeathService,PermissionService};
use EasyHelp\Validators\DeathValidator;

$pdo=Database::connection();$service=new DeathService();$permissions=new PermissionService();$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$facilityUser=(int)$pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();
$districtUser=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
$nationalUser=(int)$pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();
$district=(int)$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$facility=(int)$pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();
$cause=(int)$pdo->query("SELECT id FROM death_causes WHERE code='DEMO-NAT'")->fetchColumn();
$data=['deceased_first_name'=>'Joseph','deceased_middle_name'=>'Demo','deceased_last_name'=>'Koroma','sex'=>'MALE',
 'date_of_birth'=>'1950-04-02','death_date'=>'2026-07-21','death_time'=>'14:10','place_of_death'=>'EasyHelp Central Hospital Demo',
 'residence'=>'Fictional demonstration address','district_id'=>$district,'chiefdom_id'=>'','town_id'=>'','health_facility_id'=>$facility,
 'death_cause_id'=>$cause,'cause_details'=>'Fictional natural-cause test description','medically_certified'=>'1',
 'informant_first_name'=>'Fatmata','informant_last_name'=>'Demo','informant_relationship'=>'Daughter',
 'informant_phone'=>'000-000-001','informant_email'=>'fatmata@example.test','informant_address'=>'Demo address'];
$notification=0;$record=0;

$test('Invalid and future death details are rejected',function()use($assert,$data){$bad=array_merge($data,['death_date'=>'2999-01-01']);$assert(count(DeathValidator::notification($bad))>=1);});
$test('Facility officer creates scoped fictional death draft',function()use(&$notification,$service,$data,$facilityUser,$permissions,$pdo,$assert){$notification=$service->createDraft($data,$facilityUser,$permissions->scopesForUser($facilityUser));$assert($pdo->query("SELECT status FROM death_notifications WHERE id={$notification}")->fetchColumn()==='DRAFT');});
$test('Out-of-scope facility is rejected',function()use($service,$data,$facilityUser,$assert){try{$service->createDraft(array_merge($data,['health_facility_id'=>999999]),$facilityUser,['districts'=>[],'health_facilities'=>[1],'government_agencies'=>[]]);$assert(false);}catch(DomainException){$assert(true);}});
$test('Draft submits only once',function()use($service,&$notification,$facilityUser,$permissions,$assert){$service->submit($notification,$facilityUser,$permissions->scopesForUser($facilityUser));try{$service->submit($notification,$facilityUser,$permissions->scopesForUser($facilityUser));$assert(false);}catch(DomainException){$assert(true);}});
$test('District review creates death registration and citizen',function()use($service,&$notification,&$record,$districtUser,$permissions,$pdo,$assert){$record=$service->accept($notification,$districtUser,$permissions->scopesForUser($districtUser));$row=$pdo->query("SELECT status,deceased_citizen_id FROM death_records WHERE id={$record}")->fetch();$assert($row['status']==='UNDER_REVIEW'&&(int)$row['deceased_citizen_id']>0);});
$test('National approval marks citizen deceased atomically',function()use($service,&$record,$nationalUser,$pdo,$assert){$service->decide($record,'approve','Approved after fictional medical review.',$nationalUser);$row=$pdo->query("SELECT d.status,c.status citizen_status,c.deceased_at FROM death_records d JOIN citizens c ON c.id=d.deceased_citizen_id WHERE d.id={$record}")->fetch();$assert($row['status']==='APPROVED'&&$row['citizen_status']==='DECEASED'&&$row['deceased_at']!==null);});
$test('Approval and audit histories are recorded',function()use($pdo,&$record,$assert){$assert((int)$pdo->query("SELECT COUNT(*) FROM approval_history WHERE death_record_id={$record}")->fetchColumn()===2);$assert((int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type IN('death_notifications','death_records')")->fetchColumn()>=4);});

if($record){$row=$pdo->query("SELECT deceased_citizen_id,informant_id FROM death_records WHERE id={$record}")->fetch();$pdo->exec("DELETE FROM approval_history WHERE death_record_id={$record}");$pdo->exec("DELETE FROM death_records WHERE id={$record}");$pdo->exec("DELETE FROM death_notifications WHERE id={$notification}");$pdo->exec('DELETE FROM citizens WHERE id='.(int)$row['deceased_citizen_id']);$pdo->exec('DELETE FROM informants WHERE id='.(int)$row['informant_id']);$pdo->exec("DELETE FROM audit_logs WHERE entity_type IN('death_notifications','death_records')");}
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
