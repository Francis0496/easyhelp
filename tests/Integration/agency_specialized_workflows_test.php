<?php
declare(strict_types=1);

require dirname(__DIR__) . '/Support/isolated_database.php';
require EASYHELP_ROOT . '/database/seed_development_users.php';

use EasyHelp\Core\Database;
use EasyHelp\Services\{AgencyVerificationService, BirthService, CertificateService, CitizenService, DeathService, PermissionService};
use EasyHelp\Validators\AgencyVerificationValidator;

$pdo = Database::connection();
$agencyService = new AgencyVerificationService();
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

// Retrieve test actors
$immUser = (int) $pdo->query("SELECT id FROM users WHERE username='immigration.officer'")->fetchColumn();
$policeUser = (int) $pdo->query("SELECT id FROM users WHERE username='police.officer'")->fetchColumn();
$facilityUser = (int) $pdo->query("SELECT id FROM users WHERE username='facility.officer'")->fetchColumn();
$districtUser = (int) $pdo->query("SELECT id FROM users WHERE username='district.registrar'")->fetchColumn();
$nationalUser = (int) $pdo->query("SELECT id FROM users WHERE username='national.registrar'")->fetchColumn();

$immAgency = (int) $pdo->query("SELECT ga.id FROM government_agencies ga JOIN institutions i ON i.id=ga.institution_id WHERE i.code='EH-AGENCY-IMM'")->fetchColumn();
$policeAgency = (int) $pdo->query("SELECT ga.id FROM government_agencies ga JOIN institutions i ON i.id=ga.institution_id WHERE i.code='EH-AGENCY-SLP'")->fetchColumn();
$districtId = (int) $pdo->query("SELECT id FROM districts WHERE code='WUR'")->fetchColumn();
$facilityId = (int) $pdo->query("SELECT id FROM health_facilities WHERE facility_code='EHH-WUR-001'")->fetchColumn();

// Create sample parent citizen
$motherData = [
    'first_name' => 'Fatmata',
    'middle_name' => 'Kadiatu',
    'last_name' => 'Kamara',
    'sex' => 'FEMALE',
    'date_of_birth' => '1990-05-12',
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'marital_status' => 'MARRIED',
    'residential_address' => '12 Wilkinson Road, Freetown',
];
$motherId = $citizenService->create($motherData, $nationalUser, ['districts' => []]);
$motherNumber = (string) $pdo->query("SELECT citizen_number FROM citizens WHERE id={$motherId}")->fetchColumn();

$unrelatedData = [
    'first_name' => 'Unrelated',
    'last_name' => 'Person',
    'sex' => 'MALE',
    'date_of_birth' => '1985-01-01',
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'marital_status' => 'SINGLE',
    'residential_address' => '5 Pademba Road, Freetown',
];
$unrelatedId = $citizenService->create($unrelatedData, $nationalUser, ['districts' => []]);
$unrelatedNumber = (string) $pdo->query("SELECT citizen_number FROM citizens WHERE id={$unrelatedId}")->fetchColumn();

// Create sample child birth record
$birthData = [
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'health_facility_id' => $facilityId,
    'child_first_name' => 'Mohamed',
    'child_middle_name' => 'Alie',
    'child_last_name' => 'Kamara',
    'child_sex' => 'MALE',
    'birth_date' => '2020-04-15',
    'birth_time' => '10:00',
    'place_of_birth' => 'EasyHelp Central Hospital Demo',
    'birth_type' => 'SINGLE',
    'mother_first_name' => 'Fatmata',
    'mother_last_name' => 'Kamara',
    'mother_citizen_id' => $motherId,
    'father_first_name' => '',
    'father_last_name' => '',
    'informant_first_name' => 'Alpha',
    'informant_last_name' => 'Informant',
    'informant_relationship' => 'Parent',
    'informant_phone' => '',
    'informant_email' => '',
    'informant_address' => '',
];

$birthNotif = $birthService->createDraft($birthData, $facilityUser, $permissions->scopesForUser($facilityUser));
$birthService->submit($birthNotif, $facilityUser, $permissions->scopesForUser($facilityUser));
$birthRecord = $birthService->accept($birthNotif, $districtUser, $permissions->scopesForUser($districtUser));
$birthService->decide($birthRecord, 'approve', 'Approved for integration test.', $nationalUser);

// Link child citizen to mother in birth record
$pdo->prepare('UPDATE birth_records SET mother_citizen_id=:mom WHERE id=:b')->execute(['mom' => $motherId, 'b' => $birthRecord]);
$childCitizenId = (int) $pdo->query("SELECT child_citizen_id FROM birth_records WHERE id={$birthRecord}")->fetchColumn();
$birthRegNumber = (string) $pdo->query("SELECT registration_number FROM birth_records WHERE id={$birthRecord}")->fetchColumn();
$childNumber = (string) $pdo->query("SELECT citizen_number FROM citizens WHERE id={$childCitizenId}")->fetchColumn();

// Create adult citizen for police age test
$adultData = [
    'first_name' => 'Ibrahim',
    'last_name' => 'Bangura',
    'sex' => 'MALE',
    'date_of_birth' => '1998-11-20',
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'marital_status' => 'SINGLE',
    'residential_address' => '20 Kissy Road, Freetown',
];
$adultId = $citizenService->create($adultData, $nationalUser, ['districts' => []]);
$adultNumber = (string) $pdo->query("SELECT citizen_number FROM citizens WHERE id={$adultId}")->fetchColumn();

// Create deceased citizen for police deceased test
$deceasedCitizenData = [
    'first_name' => 'Samuel',
    'last_name' => 'Conteh',
    'sex' => 'MALE',
    'date_of_birth' => '1960-03-10',
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'marital_status' => 'MARRIED',
    'residential_address' => '7 Siaka Stevens Street, Freetown',
];
$deceasedCitizenId = $citizenService->create($deceasedCitizenData, $nationalUser, ['districts' => []]);
$deceasedNumber = (string) $pdo->query("SELECT citizen_number FROM citizens WHERE id={$deceasedCitizenId}")->fetchColumn();

$causeId = (int) $pdo->query("SELECT id FROM death_causes WHERE code='DEMO-NAT'")->fetchColumn();
$deathData = [
    'district_id' => $districtId,
    'chiefdom_id' => '',
    'town_id' => '',
    'health_facility_id' => $facilityId,
    'deceased_first_name' => 'Samuel',
    'deceased_last_name' => 'Conteh',
    'sex' => 'MALE',
    'date_of_birth' => '1960-03-10',
    'death_date' => '2026-02-14',
    'death_time' => '14:30',
    'place_of_death' => 'EasyHelp Central Hospital Demo',
    'death_cause_id' => $causeId,
    'medically_certified' => 1,
    'medical_certifier_name' => 'Dr. Demonstration Certifier',
    'medical_certifier_title' => 'Medical Officer',
    'informant_first_name' => 'Mary',
    'informant_last_name' => 'Conteh',
    'informant_relationship' => 'Spouse',
    'informant_phone' => '',
    'informant_email' => '',
    'informant_address' => '',
];
$deathNotif = $deathService->createDraft($deathData, $facilityUser, $permissions->scopesForUser($facilityUser));
$deathService->submit($deathNotif, $facilityUser, $permissions->scopesForUser($facilityUser));
$deathRecord = $deathService->accept($deathNotif, $districtUser, $permissions->scopesForUser($districtUser));
$deathService->decide($deathRecord, 'approve', 'Approved for police deceased test.', $nationalUser);
$pdo->prepare('UPDATE death_records SET deceased_citizen_id=:cid WHERE id=:d')->execute(['cid' => $deceasedCitizenId, 'd' => $deathRecord]);
$pdo->prepare('UPDATE citizens SET status="DECEASED", deceased_at="2026-02-14 14:30:00" WHERE id=:cid')->execute(['cid' => $deceasedCitizenId]);
$deathRegNumber = (string) $pdo->query("SELECT registration_number FROM death_records WHERE id={$deathRecord}")->fetchColumn();

// --- TEST SUITE ---

$test('Immigration officer and Police officer accounts are properly scoped', function () use ($permissions, $immUser, $policeUser, $immAgency, $policeAgency, $assert) {
    $immScopes = $permissions->scopesForUser($immUser);
    $policeScopes = $permissions->scopesForUser($policeUser);
    $assert(in_array($immAgency, $immScopes['government_agencies'], true), 'Immigration officer scoped to EH-AGENCY-IMM');
    $assert(in_array($policeAgency, $policeScopes['government_agencies'], true), 'Police officer scoped to EH-AGENCY-SLP');
});

$test('Immigration lineage verification confirms valid parent-child descent', function () use ($agencyService, $immUser, $immAgency, $childNumber, $motherNumber, $assert) {
    $res = $agencyService->verifyImmigrationLineage([
        'government_agency_id' => $immAgency,
        'child_identifier' => $childNumber,
        'parent_identifier' => $motherNumber,
        'purpose' => 'Passport applicant nationality and citizenship verification.',
        'request_reference' => 'PPT-TEST-001',
    ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'VALID', 'Expected VALID outcome');
    $assert($res['relationship_confirmed'] === true, 'Lineage confirmed');
    $assert($res['child_limited_name'] === 'Mohamed K.', 'Limited child name');
    $assert($res['parent_limited_name'] === 'Fatmata K.', 'Limited parent name');
    $assert(str_contains($res['citizenship_basis'], 'Descent'), 'Citizenship by descent confirmed');
});

$test('Immigration lineage verification rejects unlinked citizen pairing', function () use ($agencyService, $immUser, $immAgency, $childNumber, $unrelatedNumber, $assert) {
    $res = $agencyService->verifyImmigrationLineage([
        'government_agency_id' => $immAgency,
        'child_identifier' => $childNumber,
        'parent_identifier' => $unrelatedNumber,
        'purpose' => 'Passport applicant citizenship verification.',
        'request_reference' => 'PPT-TEST-002',
    ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'INVALID', 'Expected INVALID outcome');
    $assert($res['relationship_confirmed'] === false, 'Relationship should be false');
});

$test('Immigration lineage returns NOT_FOUND for unknown identifiers', function () use ($agencyService, $immUser, $immAgency, $assert) {
    $res = $agencyService->verifyImmigrationLineage([
        'government_agency_id' => $immAgency,
        'child_identifier' => 'SL-CIT-UNKNOWN-999',
        'parent_identifier' => 'SL-CIT-UNKNOWN-888',
        'purpose' => 'Passport applicant citizenship verification.',
        'request_reference' => 'PPT-TEST-003',
    ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'NOT_FOUND', 'Expected NOT_FOUND');
    $assert($res['relationship_confirmed'] === false, 'Relationship should be false');
});

$test('Immigration birth and age verification matches valid registration and DOB', function () use ($agencyService, $immUser, $immAgency, $birthRegNumber, $assert) {
    $res = $agencyService->verifyImmigrationAge([
        'government_agency_id' => $immAgency,
        'registration_number' => $birthRegNumber,
        'claimed_date_of_birth' => '2020-04-15',
        'purpose' => 'Passport applicant age consistency verification.',
        'request_reference' => 'PPT-TEST-004',
    ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'VALID', 'Expected VALID');
    $assert($res['date_of_birth_matches'] === true, 'DOB should match');
    $assert($res['limited_name'] === 'Mohamed K.', 'Limited name returned');
    $assert($res['record_status'] === 'APPROVED', 'Record status returned');
});

$test('Immigration birth and age verification flags mismatched date of birth', function () use ($agencyService, $immUser, $immAgency, $birthRegNumber, $assert) {
    $res = $agencyService->verifyImmigrationAge([
        'government_agency_id' => $immAgency,
        'registration_number' => $birthRegNumber,
        'claimed_date_of_birth' => '2015-01-01',
        'purpose' => 'Passport applicant age consistency verification.',
        'request_reference' => 'PPT-TEST-005',
    ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'INVALID', 'Expected INVALID');
    $assert($res['date_of_birth_matches'] === false, 'DOB mismatch detected');
});

$test('Police deceased verification confirms deceased citizen with cause category', function () use ($agencyService, $policeUser, $policeAgency, $deceasedNumber, $assert) {
    $res = $agencyService->verifyPoliceDeceasedStatus([
        'government_agency_id' => $policeAgency,
        'identifier' => $deceasedNumber,
        'purpose' => 'Criminal investigation into reported deceased subject.',
        'request_reference' => 'SLP-CID-001',
    ], $policeUser, [$policeAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'VALID', 'Expected VALID');
    $assert($res['is_recorded_deceased'] === true, 'Citizen recorded deceased');
    $assert($res['limited_name'] === 'Samuel C.', 'Limited name returned');
    $assert($res['death_date'] === '2026-02-14', 'Death date returned');
    $assert($res['cause_category'] === 'Natural causes', 'Cause category returned');
});

$test('Police deceased verification confirms living citizen as not deceased', function () use ($agencyService, $policeUser, $policeAgency, $adultNumber, $assert) {
    $res = $agencyService->verifyPoliceDeceasedStatus([
        'government_agency_id' => $policeAgency,
        'identifier' => $adultNumber,
        'purpose' => 'Police identity and civil status inquiry.',
        'request_reference' => 'SLP-CID-002',
    ], $policeUser, [$policeAgency], '127.0.0.1', 'unit-test');

    $assert($res['outcome'] === 'VALID', 'Expected VALID');
    $assert($res['is_recorded_deceased'] === false, 'Citizen is not deceased');
    $assert($res['death_date'] === null, 'Death date null');
});

$test('Police age confirmation accurately classifies adults and juveniles', function () use ($agencyService, $policeUser, $policeAgency, $adultNumber, $childNumber, $assert) {
    // Adult check (born 1998)
    $adultRes = $agencyService->verifyPoliceAgeConfirmation([
        'government_agency_id' => $policeAgency,
        'identifier' => $adultNumber,
        'claimed_date_of_birth' => '1998-11-20',
        'purpose' => 'Court filing jurisdiction and adult classification check.',
        'request_reference' => 'SLP-COURT-001',
    ], $policeUser, [$policeAgency], '127.0.0.1', 'unit-test');

    $assert($adultRes['outcome'] === 'VALID', 'Adult outcome VALID');
    $assert($adultRes['age_classification'] === 'ADULT (18+)', 'Classified as adult');
    $assert($adultRes['approximate_age_years'] >= 18, 'Approximate age >= 18');

    // Juvenile check (born 2020)
    $juvRes = $agencyService->verifyPoliceAgeConfirmation([
        'government_agency_id' => $policeAgency,
        'identifier' => $childNumber,
        'claimed_date_of_birth' => '2020-04-15',
        'purpose' => 'Juvenile court jurisdiction check.',
        'request_reference' => 'SLP-COURT-002',
    ], $policeUser, [$policeAgency], '127.0.0.1', 'unit-test');

    $assert($juvRes['outcome'] === 'VALID', 'Juvenile outcome VALID');
    $assert($juvRes['age_classification'] === 'JUVENILE (UNDER 18)', 'Classified as juvenile');
    $assert($juvRes['approximate_age_years'] < 18, 'Approximate age < 18');
});

$test('Cross-agency scope violations are strictly rejected', function () use ($agencyService, $immUser, $policeUser, $immAgency, $policeAgency, $deceasedNumber, $childNumber, $motherNumber, $assert) {
    // Immigration officer attempts to verify under Police Agency ID
    try {
        $agencyService->verifyPoliceDeceasedStatus([
            'government_agency_id' => $policeAgency,
            'identifier' => $deceasedNumber,
            'purpose' => 'Cross agency violation attempt.',
            'request_reference' => 'HACK-01',
        ], $immUser, [$immAgency], '127.0.0.1', 'unit-test');
        $assert(false, 'Should have rejected out-of-scope agency');
    } catch (DomainException $e) {
        $assert(str_contains($e->getMessage(), 'outside your assigned scope'), 'Correct domain exception thrown');
    }

    // Police officer attempts to verify under Immigration Agency ID
    try {
        $agencyService->verifyImmigrationLineage([
            'government_agency_id' => $immAgency,
            'child_identifier' => $childNumber,
            'parent_identifier' => $motherNumber,
            'purpose' => 'Cross agency violation attempt.',
            'request_reference' => 'HACK-02',
        ], $policeUser, [$policeAgency], '127.0.0.1', 'unit-test');
        $assert(false, 'Should have rejected out-of-scope agency');
    } catch (DomainException $e) {
        $assert(str_contains($e->getMessage(), 'outside your assigned scope'), 'Correct domain exception thrown');
    }
});

$test('Specialized validator rejects short purposes and invalid dates', function () use ($assert) {
    $err1 = AgencyVerificationValidator::validateImmigrationLineage([
        'government_agency_id' => 1,
        'child_identifier' => 'CH-1',
        'parent_identifier' => 'PR-1',
        'purpose' => 'short',
    ]);
    $assert(count($err1) === 1 && str_contains($err1[0], 'between 10 and 255'), 'Short purpose rejected');

    $err2 = AgencyVerificationValidator::validateImmigrationAge([
        'government_agency_id' => 1,
        'registration_number' => 'BREG-1',
        'claimed_date_of_birth' => 'invalid-date',
        'purpose' => 'Valid authorized purpose statement.',
    ]);
    $assert(count($err2) === 1 && str_contains($err2[0], 'YYYY-MM-DD'), 'Invalid date rejected');
});

$test('Verification history records distinct verification types', function () use ($agencyService, $immUser, $immAgency, $policeUser, $policeAgency, $assert) {
    $immHistory = $agencyService->history($immUser, [$immAgency], true);
    $assert(count($immHistory) >= 3, 'Immigration history contains records');
    $types = array_column($immHistory, 'verification_type');
    $assert(in_array('IMMIGRATION_LINEAGE', $types, true), 'Lineage in history');
    $assert(in_array('IMMIGRATION_AGE', $types, true), 'Age in history');

    $policeHistory = $agencyService->history($policeUser, [$policeAgency], true);
    $pTypes = array_column($policeHistory, 'verification_type');
    $assert(in_array('POLICE_DECEASED', $pTypes, true), 'Deceased in police history');
    $assert(in_array('POLICE_AGE', $pTypes, true), 'Age in police history');
});

$test('Audit log contains immutable events with hashed client environment', function () use ($pdo, $immUser, $policeUser, $assert) {
    $count = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE user_id IN ({$immUser}, {$policeUser}) AND event_type='AGENCY_VERIFICATION'")->fetchColumn();
    $assert($count >= 6, 'Audit logs recorded for agency verification events');

    $q = $pdo->query("SELECT requester_ip_hash, user_agent_hash FROM certificate_verifications WHERE requested_by_user_id IN ({$immUser}, {$policeUser}) LIMIT 1");
    $row = $q->fetch();
    $assert(strlen((string) $row['requester_ip_hash']) === 64, 'IP is HMAC-SHA256 hashed');
    $assert(strlen((string) $row['user_agent_hash']) === 64, 'User agent is HMAC-SHA256 hashed');
});

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
