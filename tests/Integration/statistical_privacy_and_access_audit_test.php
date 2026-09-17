<?php
declare(strict_types=1);

require dirname(__DIR__) . '/Support/isolated_database.php';
require EASYHELP_ROOT . '/database/seed_development_users.php';

use EasyHelp\Core\{Database, Session};
use EasyHelp\Services\{AuthService, BirthService, CertificateService, CitizenService, DeathService, PermissionService, ReportService};
use EasyHelp\Controllers\{BirthController, CertificateController, CitizenController, DeathController};

$pdo = Database::connection();
$reportService = new ReportService();
$birthService = new BirthService();
$deathService = new DeathService();
$citizenService = new CitizenService();
$certificateService = new CertificateService();
$permissions = new PermissionService();

$pass = 0;
$fail = 0;

$test = static function (string $name, callable $fn) use (&$pass, &$fail): void {
    try {
        $fn();
        $pass++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        $fail++;
        echo "[FAIL] {$name}: {$e->getMessage()} at line {$e->getLine()}\n";
    }
};

$assert = static function (bool $cond, string $msg = 'Assertion failed'): void {
    if (!$cond) throw new RuntimeException($msg);
};

// Retrieve test users
$nationalUser = (int) $pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();
$districtUser = (int) $pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
$facilityUser = (int) $pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();

$districtId = (int) $pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$facilityId = (int) $pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();

// --- 1. STATISTICAL PRIVACY TESTS ---

$test('displayCount suppresses counts below privacy threshold', function () use ($reportService, $assert) {
    $assert($reportService->displayCount(0) === '0', '0 is rendered as 0');
    $assert($reportService->displayCount(1) === '<3', '1 is suppressed as <3');
    $assert($reportService->displayCount(2) === '<3', '2 is suppressed as <3');
    $assert($reportService->displayCount(3) === '3', '3 is displayed');
    $assert($reportService->displayCount(15) === '15', '15 is displayed');
});

$test('calculateBarWidth prevents mathematical disclosure of suppressed counts', function () use ($assert) {
    $w0 = ReportService::calculateBarWidth(0, 100);
    $w1 = ReportService::calculateBarWidth(1, 100);
    $w2 = ReportService::calculateBarWidth(2, 100);
    $w10 = ReportService::calculateBarWidth(10, 100);
    $w50 = ReportService::calculateBarWidth(50, 100);

    $assert($w0 === 0, 'Zero count produces 0% bar');
    $assert($w1 === 4, 'Count of 1 produces base suppressed width (4%)');
    $assert($w2 === 4, 'Count of 2 produces base suppressed width (4%)');
    $assert($w1 === $w2, 'Counts of 1 and 2 produce identical bar widths (mathematical non-disclosure)');
    $assert($w10 === 10, 'Count of 10 with max 100 produces 10%');
    $assert($w50 === 50, 'Count of 50 with max 100 produces 50%');
});

$test('CSV export uniformly applies privacy suppression to small cells', function () use ($reportService, $assert) {
    $dummyReport = [
        'births_by_district' => [
            ['label' => 'Western Area Urban', 'total' => 1],
            ['label' => 'Bo', 'total' => 2],
            ['label' => 'Kenema', 'total' => 5],
        ],
    ];
    $csv = $reportService->csv($dummyReport, 'births_by_district');
    $assert(str_contains($csv, '<3'), 'CSV contains suppressed <3 value');
    $assert(!str_contains($csv, 'Western Area Urban,1') && !str_contains($csv, 'Western Area Urban,"1"'), 'Raw count 1 not present in CSV');
    $assert(!str_contains($csv, 'Bo,2') && !str_contains($csv, 'Bo,"2"'), 'Raw count 2 not present in CSV');
    $assert(str_contains($csv, 'Kenema,5') || str_contains($csv, 'Kenema,"5"'), 'Raw count 5 is present in CSV');
});

// --- 2. CONFIRMED RECORD-VIEW AUDITING TESTS ---

// Create test records
$citizenData = [
    'first_name' => 'Kadiatu',
    'last_name' => 'Sesay',
    'sex' => 'FEMALE',
    'date_of_birth' => '1995-08-22',
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'marital_status' => 'SINGLE',
    'residential_address' => '15 Campbell Street, Freetown',
];
$citizenId = $citizenService->create($citizenData, $nationalUser, ['districts' => []]);

$birthData = [
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'health_facility_id' => $facilityId,
    'child_first_name' => 'Sorie',
    'child_last_name' => 'Sesay',
    'child_sex' => 'MALE',
    'birth_date' => '2026-01-10',
    'birth_time' => '08:00',
    'place_of_birth' => 'EasyHelp Central Hospital Demo',
    'birth_type' => 'SINGLE',
    'mother_first_name' => 'Kadiatu',
    'mother_last_name' => 'Sesay',
    'mother_citizen_id' => $citizenId,
    'informant_first_name' => 'Alpha',
    'informant_last_name' => 'Informant',
    'informant_relationship' => 'Parent',
];
$birthNotifId = $birthService->createDraft($birthData, $facilityUser, $permissions->scopesForUser($facilityUser));
$birthService->submit($birthNotifId, $facilityUser, $permissions->scopesForUser($facilityUser));
$birthRecordId = $birthService->accept($birthNotifId, $districtUser, $permissions->scopesForUser($districtUser));
$birthService->decide($birthRecordId, 'approve', 'Approved for auditing test.', $nationalUser);

$certificateId = $certificateService->issue('BIRTH', $birthRecordId, $nationalUser);

$causeId = (int) $pdo->query("SELECT id FROM death_causes LIMIT 1")->fetchColumn();
$deathData = [
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'health_facility_id' => $facilityId,
    'deceased_first_name' => 'Audit',
    'deceased_last_name' => 'Subject',
    'sex' => 'MALE',
    'date_of_birth' => '1955-04-12',
    'death_date' => '2026-03-01',
    'death_time' => '10:00',
    'place_of_death' => 'EasyHelp Central Hospital Demo',
    'death_cause_id' => $causeId,
    'informant_first_name' => 'Mary',
    'informant_last_name' => 'Informant',
    'informant_relationship' => 'Relative',
];
$deathNotifId = $deathService->createDraft($deathData, $facilityUser, $permissions->scopesForUser($facilityUser));

// Helper to authenticate session as a specific user
$authenticateAs = function (string $username) use ($pdo): void {
    $q = $pdo->prepare('SELECT * FROM users WHERE username=:u');
    $q->execute(['u' => $username]);
    $u = $q->fetch();
    $perms = new PermissionService();
    Session::put('auth', [
        'user_id' => (int) $u['id'],
        'username' => $u['username'],
        'display_name' => trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')),
        'permissions' => $perms->forUser((int) $u['id']),
        'scopes' => $perms->scopesForUser((int) $u['id']),
    ]);
};

$test('Viewing a birth notification creates confirmed RECORD_VIEW audit event', function () use ($pdo, $birthNotifId, $nationalUser, $authenticateAs, $assert) {
    $authenticateAs('national.registrar');
    $ctrl = new BirthController();
    $ctrl->show($birthNotifId);

    $q = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id=:u AND event_type='RECORD_VIEW' AND entity_type='birth_notifications' AND entity_identifier=:id");
    $q->execute(['u' => $nationalUser, 'id' => (string) $birthNotifId]);
    $assert((int) $q->fetchColumn() >= 1, 'RECORD_VIEW logged for birth notification');
});

$test('Viewing a death notification creates confirmed RECORD_VIEW audit event', function () use ($pdo, $deathNotifId, $nationalUser, $authenticateAs, $assert) {
    $authenticateAs('national.registrar');
    $ctrl = new DeathController();
    $ctrl->show($deathNotifId);

    $q = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id=:u AND event_type='RECORD_VIEW' AND entity_type='death_notifications' AND entity_identifier=:id");
    $q->execute(['u' => $nationalUser, 'id' => (string) $deathNotifId]);
    $assert((int) $q->fetchColumn() >= 1, 'RECORD_VIEW logged for death notification');
});

$test('Viewing a citizen profile creates confirmed RECORD_VIEW audit event', function () use ($pdo, $citizenId, $nationalUser, $authenticateAs, $assert) {
    $authenticateAs('national.registrar');
    $ctrl = new CitizenController();
    $ctrl->show($citizenId);

    $q = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id=:u AND event_type='RECORD_VIEW' AND entity_type='citizens' AND entity_identifier=:id");
    $q->execute(['u' => $nationalUser, 'id' => (string) $citizenId]);
    $assert((int) $q->fetchColumn() >= 1, 'RECORD_VIEW logged for citizen profile');
});

$test('Viewing a certificate creates confirmed RECORD_VIEW audit event', function () use ($pdo, $certificateId, $nationalUser, $authenticateAs, $assert) {
    $authenticateAs('national.registrar');
    $ctrl = new CertificateController();
    $ctrl->show($certificateId);

    $q = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id=:u AND event_type='RECORD_VIEW' AND entity_type='certificates' AND entity_identifier=:id");
    $q->execute(['u' => $nationalUser, 'id' => (string) $certificateId]);
    $assert((int) $q->fetchColumn() >= 1, 'RECORD_VIEW logged for certificate');
});

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
