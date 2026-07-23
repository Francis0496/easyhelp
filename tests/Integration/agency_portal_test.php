<?php
declare(strict_types=1);
require dirname(__DIR__, 2).'/bootstrap.php';

use EasyHelp\Core\Database;
use EasyHelp\Services\{AgencyVerificationService, BirthService, CertificateService, PermissionService};
use EasyHelp\Validators\AgencyVerificationValidator;

$pdo=Database::connection();$agencyService=new AgencyVerificationService();$birth=new BirthService();$certificateService=new CertificateService();$permissions=new PermissionService();$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$agencyUser=(int)$pdo->query("SELECT id FROM users WHERE username='agency.officer'")->fetchColumn();
$facilityUser=(int)$pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();
$districtUser=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
$nationalUser=(int)$pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();
$agency=(int)$pdo->query("SELECT government_agency_id FROM user_government_agencies WHERE user_id={$agencyUser} LIMIT 1")->fetchColumn();
$district=(int)$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$facility=(int)$pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();
$data=['district_id'=>$district,'chiefdom_id'=>'','town_id'=>'','health_facility_id'=>$facility,'child_first_name'=>'Agency','child_middle_name'=>'Portal','child_last_name'=>'Subject','child_sex'=>'MALE','birth_date'=>'2026-07-19','birth_time'=>'09:15','place_of_birth'=>'EasyHelp Central Hospital Demo','birth_type'=>'SINGLE','mother_first_name'=>'Fictional','mother_last_name'=>'Parent','father_first_name'=>'','father_last_name'=>'','informant_first_name'=>'Demo','informant_last_name'=>'Informant','informant_relationship'=>'Guardian','informant_phone'=>'','informant_email'=>'','informant_address'=>''];
$notification=$birth->createDraft($data,$facilityUser,$permissions->scopesForUser($facilityUser));$birth->submit($notification,$facilityUser,$permissions->scopesForUser($facilityUser));$record=$birth->accept($notification,$districtUser,$permissions->scopesForUser($districtUser));$birth->decide($record,'approve','Approved for agency portal test.',$nationalUser);$certificate=$certificateService->issue('BIRTH',$record,$nationalUser);$number=$pdo->query("SELECT certificate_number FROM certificates WHERE id={$certificate}")->fetchColumn();

$test('Agency account has verification permission and assignment',function()use($permissions,$agencyUser,$agency,$assert){$assert(in_array('agencies.verify',$permissions->forUser($agencyUser),true)&&$agency>0);});
$test('Validation rejects malformed certificate and short purpose',function()use($assert){$assert(count(AgencyVerificationValidator::validate(['certificate_number'=>'bad','purpose'=>'short','government_agency_id'=>0]))===3);});
$test('Out-of-scope agency is rejected',function()use($agencyService,$agencyUser,$number,$assert){try{$agencyService->verify(['government_agency_id'=>999999,'certificate_number'=>$number,'purpose'=>'Authorized benefit eligibility check.','request_reference'=>'TEST-1'],$agencyUser,[1],'127.0.0.1','test');$assert(false);}catch(DomainException){$assert(true);}});
$result=[];
$test('Authorized verification returns privacy-limited result',function()use($agencyService,$agencyUser,$agency,$number,&$result,$assert){$result=$agencyService->verify(['government_agency_id'=>$agency,'certificate_number'=>$number,'purpose'=>'Authorized benefit eligibility check.','request_reference'=>'TEST-VALID'],$agencyUser,[$agency],'127.0.0.1','test-agent');$assert($result['outcome']==='VALID'&&$result['limited_name']==='Agency S.'&&!array_key_exists('birth_date',$result)&&!array_key_exists('citizen_id',$result));});
$test('Not-found verification is recorded without disclosure',function()use($agencyService,$agencyUser,$agency,$assert){$result=$agencyService->verify(['government_agency_id'=>$agency,'certificate_number'=>'BCERT-2026-0000000000','purpose'=>'Authorized identity document check.','request_reference'=>'TEST-MISSING'],$agencyUser,[$agency],'127.0.0.1','test-agent');$assert($result===['outcome'=>'NOT_FOUND']);});
$test('History is constrained to assigned agency and includes audit data',function()use($agencyService,$agencyUser,$agency,$assert){$rows=$agencyService->history($agencyUser,[$agency],true);$assert(count($rows)>=2&&$rows[0]['government_agency_id']==$agency);});
$test('Agency events create immutable application audit entries',function()use($pdo,$agencyUser,$assert){$count=(int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE user_id={$agencyUser} AND event_type='AGENCY_VERIFICATION'")->fetchColumn();$assert($count>=2);});

$pdo->exec("DELETE FROM audit_logs WHERE user_id={$agencyUser} AND event_type='AGENCY_VERIFICATION'");
$pdo->exec("DELETE FROM certificate_verifications WHERE requested_by_user_id={$agencyUser} AND request_reference LIKE 'TEST-%'");
$pdo->exec("DELETE FROM certificates WHERE id={$certificate}");
$row=$pdo->query("SELECT child_citizen_id,mother_citizen_id,father_citizen_id,informant_id FROM birth_records WHERE id={$record}")->fetch();
$pdo->exec("DELETE FROM approval_history WHERE birth_record_id={$record}");$pdo->exec("DELETE FROM birth_records WHERE id={$record}");$pdo->exec("DELETE FROM birth_notifications WHERE id={$notification}");
$citizens=array_filter([$row['child_citizen_id'],$row['mother_citizen_id'],$row['father_citizen_id']]);$list=implode(',',array_map('intval',$citizens));if($list){$pdo->exec("DELETE FROM citizen_relationships WHERE citizen_id IN({$list}) OR related_citizen_id IN({$list})");$pdo->exec("DELETE FROM citizens WHERE id IN({$list})");}$pdo->exec('DELETE FROM informants WHERE id='.(int)$row['informant_id']);$pdo->exec("DELETE FROM audit_logs WHERE entity_type IN('birth_notifications','birth_records','certificates')");
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
