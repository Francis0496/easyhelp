<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/bootstrap.php';

use EasyHelp\Core\Database;

if (PHP_SAPI !== 'cli') exit(1);
$accounts = [
 ['super.admin','super.admin@example.test','Sample','Administrator','super_administrator','EH-NATIONAL'],
 ['national.registrar','national.registrar@example.test','Sample','National Registrar','national_registrar','EH-NATIONAL'],
 ['district.registrar','district.registrar@example.test','Sample','District Registrar','district_registrar','EH-NATIONAL'],
 ['facility.officer','facility.officer@example.test','Sample','Facility Officer','health_facility_officer','EH-HOSP-WUR'],
 ['agency.officer','agency.officer@example.test','Sample','Agency Officer','government_agency_officer','EH-AGENCY-01'],
 ['immigration.officer','immigration.officer@example.test','Sample','Immigration Officer','government_agency_officer','EH-AGENCY-IMM'],
 ['police.officer','police.officer@example.test','Sample','Police Investigator','government_agency_officer','EH-AGENCY-SLP'],
 ['statistics.officer','statistics.officer@example.test','Sample','Statistics Officer','statistics_officer','EH-STATS'],
 ['public.user','public.user@example.test','Sample','Public User','public_user',null],
];
$password='EasyHelp-Demo-2026!';
$pdo=Database::connection();
$pdo->beginTransaction();
try {
 foreach ($accounts as [$username,$email,$first,$last,$role,$institution]) {
  $iq=$pdo->prepare('SELECT id FROM institutions WHERE code=:code'); $iq->execute(['code'=>$institution]); $iid=$institution ? $iq->fetchColumn() : null;
  $rq=$pdo->prepare('SELECT id FROM roles WHERE name=:name'); $rq->execute(['name'=>$role]); $rid=$rq->fetchColumn();
  $q=$pdo->prepare('INSERT INTO users(institution_id,username,email,password_hash,first_name,last_name,status,password_changed_at)
   VALUES(:institution,:username,:email,:hash,:first,:last,"ACTIVE",NOW())
   ON DUPLICATE KEY UPDATE institution_id=VALUES(institution_id),password_hash=VALUES(password_hash),status="ACTIVE",failed_login_count=0,locked_until=NULL');
  $q->execute(['institution'=>$iid ?: null,'username'=>$username,'email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT),'first'=>$first,'last'=>$last]);
  $uq=$pdo->prepare('SELECT id FROM users WHERE username=:username'); $uq->execute(['username'=>$username]); $uid=$uq->fetchColumn();
  $pdo->prepare('DELETE FROM user_roles WHERE user_id=:id')->execute(['id'=>$uid]);
  $pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(:uid,:rid)')->execute(['uid'=>$uid,'rid'=>$rid]);
  if ($iid) {
   $pdo->prepare('INSERT INTO user_employment_profiles
    (user_id,institution_id,employee_number,employment_status,employment_started_on,created_by)
    VALUES(:user,:institution,:employee,"ACTIVE",CURRENT_DATE,:actor)
    ON DUPLICATE KEY UPDATE institution_id=VALUES(institution_id),employment_status="ACTIVE",employment_ended_on=NULL,updated_at=CURRENT_TIMESTAMP')
    ->execute(['user'=>$uid,'institution'=>$iid,'employee'=>'DEMO-'.strtoupper(str_replace('.','-',$username)),'actor'=>$uid]);
  }
 }
 $district=$pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
 $user=$pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
 $pdo->prepare('INSERT IGNORE INTO user_districts VALUES(:u,:d,NOW())')->execute(['u'=>$user,'d'=>$district]);
 $facility=$pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();
 $user=$pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();
 $pdo->prepare('INSERT IGNORE INTO user_health_facilities VALUES(:u,:f,NOW())')->execute(['u'=>$user,'f'=>$facility]);
 $agency=$pdo->query('SELECT id FROM government_agencies LIMIT 1')->fetchColumn();
 $user=$pdo->query("SELECT id FROM users WHERE username='agency.officer'")->fetchColumn();
 $pdo->prepare('INSERT IGNORE INTO user_government_agencies VALUES(:u,:a,NOW())')->execute(['u'=>$user,'a'=>$agency]);
 $immAgency=$pdo->query("SELECT ga.id FROM government_agencies ga JOIN institutions i ON i.id=ga.institution_id WHERE i.code='EH-AGENCY-IMM'")->fetchColumn();
 if ($immAgency) {
  $immUser=$pdo->query("SELECT id FROM users WHERE username='immigration.officer'")->fetchColumn();
  if ($immUser) {
   $pdo->prepare('INSERT IGNORE INTO user_government_agencies VALUES(:u,:a,NOW())')->execute(['u'=>$immUser,'a'=>$immAgency]);
  }
 }
 $slpAgency=$pdo->query("SELECT ga.id FROM government_agencies ga JOIN institutions i ON i.id=ga.institution_id WHERE i.code='EH-AGENCY-SLP'")->fetchColumn();
 if ($slpAgency) {
  $slpUser=$pdo->query("SELECT id FROM users WHERE username='police.officer'")->fetchColumn();
  if ($slpUser) {
   $pdo->prepare('INSERT IGNORE INTO user_government_agencies VALUES(:u,:a,NOW())')->execute(['u'=>$slpUser,'a'=>$slpAgency]);
  }
 }
 $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
echo "Fictional accounts created. Shared password: {$password}\n";
