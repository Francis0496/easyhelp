<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Support/isolated_database.php';

use EasyHelp\Core\{Config, Csrf, Request, Router, Session, View};
use EasyHelp\Controllers\CertificateRequestController;
use EasyHelp\Services\{CertificateRequestService, CertificateService};
use EasyHelp\Validators\CertificateValidator;

$pass = 0; $fail = 0;
$assert = static function (bool $ok, string $message = 'Assertion failed'): void { if (!$ok) throw new RuntimeException($message); };
$test = static function (string $name, callable $fn) use (&$pass, &$fail): void {
    try { $fn(); ++$pass; echo "[PASS] {$name}\n"; }
    catch (Throwable $e) { ++$fail; echo "[FAIL] {$name}: {$e->getMessage()}\n"; }
};
$denied = static function (callable $fn) use ($assert): void {
    try { $fn(); } catch (DomainException $e) { return; }
    $assert(false, 'Operation should have been refused');
};
$institution = (int) $pdo->query("SELECT id FROM institutions WHERE code='EH-NATIONAL'")->fetchColumn();
$users = [];
foreach (['national_registrar', 'district_registrar', 'public_user', 'super_administrator'] as $role) {
    $pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
        ->execute([$role, $role . '@example.test', password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT), 'Test', 'Reviewer', $institution]);
    $id = (int) $pdo->lastInsertId(); $users[$role] = $id;
    $pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$id, $role]);
    $pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
        ->execute([$id, $institution, 'TEST-' . $id]);
}
$login = static function (?int $id): void { Session::put('auth', $id ? ['user_id'=>$id, 'username'=>'test', 'display_name'=>'Test Reviewer'] : null); };
$login($users['national_registrar']);
$service = new CertificateRequestService(); $certs = new CertificateService();
$district = (int) $pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$pdo->exec("INSERT INTO citizens(citizen_number,first_name,last_name,sex) VALUES('TEST-SUBJECT','Test','Subject','FEMALE')");
$citizen = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO informants(first_name,last_name,relationship_to_subject) VALUES('Test','Informant','Parent')");
$informant = (int) $pdo->lastInsertId();
$records = [];
foreach (['BIRTH', 'DEATH'] as $type) {
    $table = $type === 'BIRTH' ? 'birth_records' : 'death_records';
    $person = $type === 'BIRTH' ? 'child_citizen_id' : 'deceased_citizen_id';
    $date = $type === 'BIRTH' ? 'birth_date' : 'death_date';
    $place = $type === 'BIRTH' ? 'place_of_birth' : 'place_of_death';
    $pdo->prepare("INSERT INTO {$table}(registration_number,{$person},informant_id,district_id,{$date},{$place},registration_date,status,registrar_id,approved_by,approved_at)
        VALUES(?,?,?,?,CURRENT_DATE,'Test location',CURRENT_DATE,'APPROVED',?,?,NOW())")
        ->execute(['TEST-' . $type, $citizen, $informant, $district, $users['national_registrar'], $users['national_registrar']]);
    $records[$type] = (int) $pdo->lastInsertId();
}
$base = ['certificate_type'=>'BIRTH','requester_name'=>'Test Applicant','subject_name'=>'Test Subject','requester_email'=>'applicant@example.test',
    'requester_phone'=>'','relationship_to_subject'=>'Parent','purpose'=>'Certificate collection'];
$submit = static function (array $overrides = []) use ($certs, $base, $pdo): array {
    $result = $certs->createRequest(array_replace($base, $overrides));
    $q = $pdo->prepare('SELECT id FROM certificate_requests WHERE request_number=?');$q->execute([$result['request_number']]);
    return $result + ['id'=>(int)$q->fetchColumn()];
};
$change = static function (int $id, string $before, string $next, array $extra = []) use ($service): void {
    $service->transition($id, array_replace(['expected_status'=>$before,'status'=>$next,'notes'=>'Internal review completed.'], $extra));
};
$request = $submit(); $id = $request['id'];
$test('Migration can be reapplied without losing requests', function () use ($pdo, $assert, $id) {
    $pdo->exec(file_get_contents(EASYHELP_ROOT . '/database/migrations/004_certificate_request_workflow.sql'));
    $assert((int)$pdo->query("SELECT COUNT(*) FROM certificate_requests WHERE id={$id}")->fetchColumn() === 1);
});
$test('Request stores only a token hash and a creation audit', function () use ($pdo, $id, $request, $assert) {
    $row=$pdo->query("SELECT tracking_token_hash FROM certificate_requests WHERE id={$id}")->fetch();
    $assert($row['tracking_token_hash']===hash('sha256',$request['tracking_token']));
    $assert((int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE entity_type='certificate_requests' AND entity_identifier='{$id}'")->fetchColumn()===1);
});
$test('Missing subject, long purpose, invalid type and array inputs are rejected', function () use ($base, $assert, $denied, $certs) {
    foreach (['subject_name'=>'','purpose'=>str_repeat('x',501),'certificate_type'=>'OTHER','requester_name'=>['bad']] as $key=>$value) {
        $data=array_replace($base,[$key=>$value]);$assert(CertificateValidator::request($data)!==[]);$denied(fn()=>$certs->createRequest($data));
    }
});
$test('Boundary-length subject and notes are accepted', function () use ($submit,$change,$service,$assert) {
    $r=$submit(['subject_name'=>str_repeat('S',200)]);
    $change($r['id'],'SUBMITTED','UNDER_REVIEW',['notes'=>str_repeat('N',1000)]);
    $assert(mb_strlen($service->details($r['id'])['request']['decision_notes'])===1000);
});
$test('Anonymous, public and district users cannot list, view or act', function () use ($login,$users,$service,$denied,$change,$id) {
    foreach ([null,$users['public_user'],$users['district_registrar']] as $user) {
        $login($user);$denied(fn()=>$service->listing());$denied(fn()=>$service->details($id));$denied(fn()=>$change($id,'SUBMITTED','UNDER_REVIEW'));
    }
    $login($users['national_registrar']);
});
$test('MFA challenge cannot be bypassed through the service', function () use ($service,$denied) {
    $config=Config::all();$required=$config;$required['security']['mfa_required']=true;Config::load($required);
    try { Session::put('mfa_verified',false);$denied(fn()=>$service->listing()); } finally { Config::load($config); }
});
$test('Cannot skip review or send malformed, missing or long transition fields', function () use ($change,$id,$denied,$service) {
    $denied(fn()=>$change($id,'SUBMITTED','READY'));
    $denied(fn()=>$change($id,'SUBMITTED','UNDER_REVIEW',['notes'=>'']));
    $denied(fn()=>$change($id,'SUBMITTED','UNDER_REVIEW',['notes'=>str_repeat('x',1001)]));
    $denied(fn()=>$change($id,'SUBMITTED','UNDER_REVIEW',['status'=>[]]));
    $denied(fn()=>$service->transition($id,[]));
});
$test('Start review succeeds; stale resubmission is refused', function () use ($change,$id,$denied,$service,$assert) {
    $change($id,'SUBMITTED','UNDER_REVIEW');$denied(fn()=>$change($id,'SUBMITTED','UNDER_REVIEW'));
    $assert($service->details($id)['request']['status']==='UNDER_REVIEW');
});
$test('Approval requires identity confirmation and matching approved registration', function () use ($change,$id,$denied) {
    $denied(fn()=>$change($id,'UNDER_REVIEW','APPROVED',['registration_number'=>'TEST-BIRTH']));
    foreach (['','TEST-DEATH',"' OR 1=1 --"] as $number) $denied(fn()=>$change($id,'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>$number]));
});
$test('Unapproved registration cannot fulfil a request', function () use ($pdo,$records,$change,$id,$denied) {
    $pdo->exec("UPDATE birth_records SET status='UNDER_REVIEW' WHERE id={$records['BIRTH']}");
    try { $denied(fn()=>$change($id,'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>'TEST-BIRTH'])); }
    finally { $pdo->exec("UPDATE birth_records SET status='APPROVED' WHERE id={$records['BIRTH']}"); }
});
$test('Approval links the verified birth and readiness requires an issued certificate', function () use ($change,$id,$service,$assert,$records,$denied) {
    $change($id,'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>'TEST-BIRTH']);
    $assert((int)$service->details($id)['request']['birth_record_id']===$records['BIRTH']);
    $denied(fn()=>$change($id,'APPROVED','READY'));
});
$test('Request management alone cannot approve a birth registration link', function () use ($pdo,$submit,$change,$denied) {
    $r=$submit();$change($r['id'],'SUBMITTED','UNDER_REVIEW');
    $role=(int)$pdo->query("SELECT id FROM roles WHERE name='national_registrar'")->fetchColumn();
    $permission=(int)$pdo->query("SELECT id FROM permissions WHERE name='births.approve'")->fetchColumn();
    $pdo->exec("DELETE FROM role_permissions WHERE role_id={$role} AND permission_id={$permission}");
    try { $denied(fn()=>$change($r['id'],'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>'TEST-BIRTH'])); }
    finally { $pdo->exec("INSERT INTO role_permissions(role_id,permission_id) VALUES({$role},{$permission})"); }
});
$certificate=$certs->issue('BIRTH',$records['BIRTH'],$users['national_registrar']);
$test('Ready links an active certificate; collection requires identity confirmation', function () use ($change,$id,$service,$assert,$certificate,$denied) {
    $change($id,'APPROVED','READY');$row=$service->details($id)['request'];
    $assert((int)$row['certificate_id']===$certificate&&$row['fulfilled_at']!==null);
    $denied(fn()=>$change($id,'READY','COLLECTED'));
});
$test('Public tracking exposes no names, contacts, record IDs or internal notes', function () use ($certs,$request,$assert) {
    $row=$certs->track($request['tracking_token']);
    $assert(array_keys($row)===['request_number','certificate_type','status','created_at','reviewed_at','fulfilled_at','collected_at','collection_on_hold']);
    $assert($row['status']==='READY');$assert($certs->track('55555')===null);
});
$test('Collection is terminal and records the reviewer and time', function () use ($change,$id,$service,$assert,$denied,$users) {
    $change($id,'READY','COLLECTED',['identity_checked'=>'1']);$row=$service->details($id)['request'];
    $assert($row['collected_at']!==null&&(int)$row['reviewed_by']===$users['national_registrar']);
    $denied(fn()=>$change($id,'READY','COLLECTED',['identity_checked'=>'1']));$denied(fn()=>$change($id,'COLLECTED','CANCELLED'));
});
$test('Complete death request follows the same controlled workflow', function () use ($submit,$change,$certs,$records,$users,$service,$assert) {
    $r=$submit(['certificate_type'=>'DEATH']);$change($r['id'],'SUBMITTED','UNDER_REVIEW');
    $change($r['id'],'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>'TEST-DEATH']);
    $certs->issue('DEATH',$records['DEATH'],$users['national_registrar']);$change($r['id'],'APPROVED','READY');
    $change($r['id'],'READY','COLLECTED',['identity_checked'=>'1']);
    $assert($service->details($r['id'])['request']['status']==='COLLECTED');
});
$test('Rejected and cancelled requests cannot be reopened', function () use ($submit,$change,$denied) {
    $r=$submit();$change($r['id'],'SUBMITTED','UNDER_REVIEW');$change($r['id'],'UNDER_REVIEW','REJECTED');
    $denied(fn()=>$change($r['id'],'REJECTED','UNDER_REVIEW'));
    $r=$submit();$change($r['id'],'SUBMITTED','CANCELLED');$denied(fn()=>$change($r['id'],'CANCELLED','UNDER_REVIEW'));
});
$test('Revoked certificate blocks collection and public tracking shows a hold', function () use ($submit,$change,$certs,$certificate,$users,$denied,$assert) {
    $r=$submit();$change($r['id'],'SUBMITTED','UNDER_REVIEW');$change($r['id'],'UNDER_REVIEW','APPROVED',['identity_checked'=>'1','registration_number'=>'TEST-BIRTH']);
    $change($r['id'],'APPROVED','READY');$certs->revoke($certificate,'Test revocation after preparation.',$users['national_registrar']);
    $denied(fn()=>$change($r['id'],'READY','COLLECTED',['identity_checked'=>'1']));
    $assert((int)$certs->track($r['tracking_token'])['collection_on_hold']===1);
    $change($r['id'],'READY','CANCELLED');
});
$test('Audit insertion failure rolls back the status update', function () use ($pdo,$submit,$change,$service,$assert) {
    $r=$submit();$pdo->exec("CREATE TRIGGER test_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Injected test failure'");
    try { try { $change($r['id'],'SUBMITTED','UNDER_REVIEW');$assert(false,'Expected database failure'); } catch (PDOException $e) {} }
    finally { $pdo->exec('DROP TRIGGER test_audit_failure'); }
    $assert($service->details($r['id'])['request']['status']==='SUBMITTED');
});
$test('Submission failure rolls back the request and audit together', function () use ($pdo,$submit,$assert) {
    $before=(int)$pdo->query('SELECT COUNT(*) FROM certificate_requests')->fetchColumn();
    $pdo->exec("CREATE TRIGGER test_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Injected test failure'");
    try { try { $submit();$assert(false,'Expected database failure'); } catch (PDOException $e) {} }
    finally { $pdo->exec('DROP TRIGGER test_audit_failure'); }
    $assert((int)$pdo->query('SELECT COUNT(*) FROM certificate_requests')->fetchColumn()===$before);
});
$test('Views escape applicant content and do not render token hashes', function () use ($submit,$service,$assert) {
    $r=$submit(['subject_name'=>'<script>alert(1)</script>']);$data=$service->details($r['id']);
    $html=View::render('registrar/certificates/request',$data+['csrf'=>Csrf::token(),'feedback'=>[]]);
    $assert(str_contains($html,'&lt;script&gt;')&&!str_contains($html,'<script>alert'));
    $assert(!isset($data['request']['tracking_token_hash']));
});
$test('Pagination and filtered counts are correct', function () use ($submit,$service,$assert) {
    for($i=0;$i<28;$i++)$submit();$data=$service->listing('SUBMITTED');
    $assert(count($data['requests'])===25&&$data['pages']>=2);$assert($service->listing('COLLECTED')['total']===2);
});
$test('Invalid filters and missing request IDs fail safely', function () use ($service,$denied,$change) {
    $denied(fn()=>$service->listing('INVALID'));$denied(fn()=>$service->details(999999));$denied(fn()=>$change(999999,'SUBMITTED','UNDER_REVIEW'));
});
$test('POST with missing CSRF is refused without updating', function () use ($submit,$assert,$service) {
    $r=$submit();$_POST=['status'=>'UNDER_REVIEW','expected_status'=>'SUBMITTED','notes'=>'Test review'];
    ob_start();(new CertificateRequestController())->update(new Request('POST','/certificate-requests/'.$r['id']),$r['id']);ob_end_clean();
    $assert(http_response_code()===419);$assert($service->details($r['id'])['request']['status']==='SUBMITTED');$_POST=[];
});
$test('Routes deny anonymous and forbidden access', function () use ($login,$users,$id,$assert) {
    $router=new Router();(require EASYHELP_ROOT.'/routes/web.php')($router);
    $login(null);ob_start();$router->dispatch(new Request('GET','/certificate-requests'));ob_end_clean();$assert(http_response_code()===302);
    $login($users['public_user']);ob_start();$router->dispatch(new Request('POST','/certificate-requests/'.$id));ob_end_clean();$assert(http_response_code()===403);
    $login($users['national_registrar']);
});
$test('Valid CSRF controller action updates only the addressed request', function () use ($submit,$service,$assert) {
    $r=$submit();$other=$submit();$_POST=['_token'=>Csrf::token(),'status'=>'UNDER_REVIEW','expected_status'=>'SUBMITTED','notes'=>'Controller review test.'];
    (new CertificateRequestController())->update(new Request('POST','/certificate-requests/'.$r['id']),$r['id']);
    $assert(http_response_code()===302);$assert($service->details($r['id'])['request']['status']==='UNDER_REVIEW');
    $assert($service->details($other['id'])['request']['status']==='SUBMITTED');$_POST=[];
});
$test('Suspension invalidates request management access immediately', function () use ($pdo,$users,$service,$denied,$login) {
    $user=$users['national_registrar'];$pdo->exec("UPDATE users SET status='SUSPENDED' WHERE id={$user}");
    try { $denied(fn()=>$service->listing()); } finally { $pdo->exec("UPDATE users SET status='ACTIVE' WHERE id={$user}");$login($user); }
});
echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail ? 1 : 0);
