<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\{BirthService,PermissionService,ReportService};
use EasyHelp\Validators\ReportFilterValidator;

$pdo=Database::connection();$birth=new BirthService();$permissions=new PermissionService();$reports=new ReportService();$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$facilityUser=(int)$pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();$districtUser=(int)$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();$nationalUser=(int)$pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();$district=(int)$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();$facility=(int)$pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();
$notifications=[];$records=[];$citizens=[];$informants=[];
for($i=1;$i<=3;$i++){$data=['district_id'=>$district,'chiefdom_id'=>'','town_id'=>'','health_facility_id'=>$facility,'child_first_name'=>'Report'.$i,'child_middle_name'=>'','child_last_name'=>'Subject','child_sex'=>$i===1?'MALE':'FEMALE','birth_date'=>'2026-01-01','birth_time'=>'10:00','place_of_birth'=>'EasyHelp Central Hospital Demo','birth_type'=>'SINGLE','mother_first_name'=>'Report','mother_last_name'=>'Parent'.$i,'father_first_name'=>'','father_last_name'=>'','informant_first_name'=>'Report','informant_last_name'=>'Informant'.$i,'informant_relationship'=>'Guardian','informant_phone'=>'','informant_email'=>'','informant_address'=>''];$n=$birth->createDraft($data,$facilityUser,$permissions->scopesForUser($facilityUser));$birth->submit($n,$facilityUser,$permissions->scopesForUser($facilityUser));$r=$birth->accept($n,$districtUser,$permissions->scopesForUser($districtUser));$birth->decide($r,'approve','Approved for aggregate reporting test.',$nationalUser);$notifications[]=$n;$records[]=$r;}
$filters=ReportFilterValidator::normalize(['from'=>'2026-01-01','to'=>'2026-12-31','district_id'=>$district]);
$report=$reports->report($filters,[$district]);
$test('Valid date and district filters are normalized',function()use($filters,$district,$assert){$assert($filters['from']==='2026-01-01'&&$filters['district_id']===$district);});
$test('Aggregate birth total is accurate',function()use($report,$assert){$assert($report['totals']['births']===3);});
$test('District grouping avoids duplicate joins',function()use($report,$assert){$assert(count($report['births_by_district'])===1&&(int)$report['births_by_district'][0]['total']===3);});
$test('Sex grouping contains only aggregate labels and counts',function()use($report,$assert){$assert(isset($report['births_by_sex'][0]['label'],$report['births_by_sex'][0]['total'])&&!isset($report['births_by_sex'][0]['first_name']));});
$test('Late registration metric uses 42-day rule',function()use($report,$assert){$assert($report['totals']['late_births']===3);});
$test('Date exclusion returns zero records',function()use($reports,$district,$assert){$f=ReportFilterValidator::normalize(['from'=>'2025-01-01','to'=>'2025-12-31']);$assert($reports->report($f,[$district])['totals']['births']===0);});
$test('Out-of-scope district is rejected',function()use($reports,$district,$assert){try{$reports->report(ReportFilterValidator::normalize(['district_id'=>9999]),[$district]);$assert(false);}catch(DomainException){$assert(true);}});
$test('Invalid reversed date range is rejected',function()use($assert){try{ReportFilterValidator::normalize(['from'=>'2026-12-31','to'=>'2026-01-01']);$assert(false);}catch(InvalidArgumentException){$assert(true);}});
$test('Small category values are privacy suppressed',function()use($reports,$assert){$assert($reports->displayCount(1)==='<3'&&$reports->displayCount(3)==='3');});
$test('CSV export protects formula-prefixed cells',function()use($reports,$assert){$assert($reports->safeCsv('=2+2')==="'=2+2"&&str_contains($reports->csv(['births_by_district'=>[['label'=>'Safe','total'=>3]]],'births_by_district'),'Safe,3'));});

foreach($records as$r){$row=$pdo->query("SELECT child_citizen_id,mother_citizen_id,father_citizen_id,informant_id FROM birth_records WHERE id={$r}")->fetch();$citizens=array_merge($citizens,array_filter([$row['child_citizen_id'],$row['mother_citizen_id'],$row['father_citizen_id']]));$informants[]=$row['informant_id'];$pdo->exec("DELETE FROM approval_history WHERE birth_record_id={$r}");}
$pdo->exec('DELETE FROM birth_records WHERE id IN('.implode(',',$records).')');$pdo->exec('DELETE FROM birth_notifications WHERE id IN('.implode(',',$notifications).')');$list=implode(',',array_map('intval',array_unique($citizens)));if($list){$pdo->exec("DELETE FROM citizen_relationships WHERE citizen_id IN({$list}) OR related_citizen_id IN({$list})");$pdo->exec("DELETE FROM citizens WHERE id IN({$list})");}$pdo->exec('DELETE FROM informants WHERE id IN('.implode(',',array_map('intval',$informants)).')');$pdo->exec("DELETE FROM audit_logs WHERE entity_type IN('birth_notifications','birth_records')");
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
