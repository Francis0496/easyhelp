<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Support/isolated_database.php';

use EasyHelp\Core\{Config, Csrf, Request, Session};
use EasyHelp\Services\{AccessReviewService, AuthService, IamRequestService, IamService, AdminService};
use EasyHelp\Controllers\Admin\{IamRequestController, AccessReviewController};

$pass = 0; $fail = 0;
$assert = static function (bool $ok, string $message = 'Assertion failed'): void {
    if (!$ok) throw new RuntimeException($message);
};
$test = static function (string $name, callable $fn) use (&$pass, &$fail): void {
    try {
        $fn();
        ++$pass;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        ++$fail;
        echo "[FAIL] {$name}: {$e->getMessage()}\n";
    }
};
$denied = static function (callable $fn) use ($assert): void {
    try {
        $fn();
    } catch (DomainException $e) {
        return;
    }
    $assert(false, 'Operation should have been refused');
};

// 1. Setup institutions and test users
$inst1 = (int) $pdo->query("SELECT id FROM institutions WHERE code='EH-NATIONAL'")->fetchColumn();
$inst2 = (int) $pdo->query("SELECT id FROM institutions WHERE code='EH-HOSP-WUR'")->fetchColumn();

// Create Super Admin (central reviewer)
$superAdminPassword = password_hash('TestPass123456!', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
    ->execute(['central_admin', 'central@example.test', $superAdminPassword, 'Central', 'Admin', $inst1]);
$centralAdminId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$centralAdminId, 'super_administrator']);
$pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$centralAdminId, $inst1, 'EMP-CENTRAL-01']);

// Create Org Admin for inst2
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
    ->execute(['org_admin', 'orgadmin@example.test', $superAdminPassword, 'Hospital', 'Admin', $inst2]);
$orgAdminId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$orgAdminId, 'health_facility_officer']);
$pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$orgAdminId, $inst2, 'EMP-ORG-01']);
$pdo->prepare("INSERT INTO organization_administrators(institution_id,user_id,assigned_by) VALUES(?,?,?)")
    ->execute([$inst2, $orgAdminId, $centralAdminId]);

// Create regular employee in inst2
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
    ->execute(['staff_member', 'staff@example.test', $superAdminPassword, 'Regular', 'Staff', $inst2]);
$staffMemberId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$staffMemberId, 'health_facility_officer']);
$pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$staffMemberId, $inst2, 'EMP-STAFF-01']);

// Create department and position in inst2 for testing
$pdo->prepare("INSERT INTO organization_departments(institution_id,code,name,status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$inst2, 'DEPT-CLINIC', 'Clinical Department']);
$deptId = (int) $pdo->lastInsertId();

$pdo->prepare("INSERT INTO organization_positions(institution_id,department_id,code,title,status) VALUES(?,?,?,?,'ACTIVE')")
    ->execute([$inst2, $deptId, 'POS-NURSE', 'Senior Nurse']);
$posId = (int) $pdo->lastInsertId();

$login = static function (int $id, string $username = 'user'): void {
    $permService = new \EasyHelp\Services\PermissionService();
    Session::put('auth', [
        'user_id' => $id,
        'username' => $username,
        'display_name' => 'User ' . $id,
        'permissions' => $permService->forUser($id),
        'scopes' => $permService->scopesForUser($id),
    ]);
};

$reqService = new IamRequestService();
$revService = new AccessReviewService();

// TEST 1: Migration repeatability
$test('Migration 005 can be reapplied without error', function () use ($pdo, $assert) {
    $sql = file_get_contents(EASYHELP_ROOT . '/database/migrations/005_iam_requests_access_reviews.sql');
    $pdo->exec($sql);
    $assert(true);
});

// TEST 2: Org Admin authorization check
$test('authorizeOrgAdmin identifies active organization administrator', function () use ($login, $orgAdminId, $inst2, $reqService, $assert) {
    $login($orgAdminId, 'org_admin');
    $actor = $reqService->authorizeOrgAdmin($inst2);
    $assert($actor === $orgAdminId, 'Should return org admin user ID');
});

// TEST 3: Non-org-admin cannot submit IAM requests
$test('Non-org-admin cannot submit IAM requests', function () use ($login, $staffMemberId, $inst2, $reqService, $denied) {
    $login($staffMemberId, 'staff_member');
    $denied(fn () => $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'CREATE',
        'justification' => 'Attempting unauthorized submission',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'username' => 'janedoe',
        'email' => 'jane@example.test',
    ]));
});

// TEST 4: Org admin cannot submit for another institution
$test('Org admin cannot submit for an institution they do not administer', function () use ($login, $orgAdminId, $inst1, $reqService, $denied) {
    $login($orgAdminId, 'org_admin');
    $denied(fn () => $reqService->submit([
        'institution_id' => $inst1,
        'request_type' => 'CREATE',
        'justification' => 'Submitting for wrong institution',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'username' => 'janedoe',
        'email' => 'jane@example.test',
    ]));
});

// TEST 5: Justification validation length
$test('Justification must be at least 10 characters', function () use ($login, $orgAdminId, $inst2, $reqService, $denied) {
    $login($orgAdminId, 'org_admin');
    $denied(fn () => $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'CREATE',
        'justification' => 'Too short',
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'username' => 'janedoe',
        'email' => 'jane@example.test',
    ]));
});

// TEST 6: Org admin submits CREATE request
$createRequestId = 0;
$test('Org admin can submit a CREATE request', function () use ($login, $orgAdminId, $inst2, $deptId, $posId, $reqService, $pdo, $assert, &$createRequestId) {
    $login($orgAdminId, 'org_admin');
    $createRequestId = $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'CREATE',
        'justification' => 'New clinical staff member recruited for clinic',
        'first_name' => 'Alice',
        'last_name' => 'Kamara',
        'username' => 'alice.kamara',
        'email' => 'alice.kamara@example.test',
        'phone' => '+23276111222',
        'temporary_password' => 'TempPassword123!',
        'role_id' => (int) $pdo->query("SELECT id FROM roles WHERE name='health_facility_officer'")->fetchColumn(),
        'employee_number' => 'EMP-ALICE-01',
        'department_id' => $deptId,
        'position_id' => $posId,
    ]);
    $assert($createRequestId > 0, 'Request ID must be positive');

    $q = $pdo->prepare('SELECT status, request_type FROM iam_requests WHERE id=?');
    $q->execute([$createRequestId]);
    $row = $q->fetch();
    $assert($row['status'] === 'PENDING', 'Status must be PENDING');
    $assert($row['request_type'] === 'CREATE', 'Type must be CREATE');
});

// TEST 7: Org admin submits a second request to test cancellation
$cancelRequestId = 0;
$test('Org admin submits request and can cancel it while PENDING', function () use ($login, $orgAdminId, $inst2, $reqService, $pdo, $assert, &$cancelRequestId) {
    $login($orgAdminId, 'org_admin');
    $cancelRequestId = $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'CREATE',
        'justification' => 'Accidental duplicate submission to be cancelled',
        'first_name' => 'Bob',
        'last_name' => 'Turay',
        'username' => 'bob.turay',
        'email' => 'bob.turay@example.test',
    ]);

    $reqService->cancel($cancelRequestId, 'PENDING');
    $q = $pdo->prepare('SELECT status FROM iam_requests WHERE id=?');
    $q->execute([$cancelRequestId]);
    $assert($q->fetchColumn() === 'CANCELLED', 'Request should be CANCELLED');
});

// TEST 8: Cannot cancel already cancelled request
$test('Cannot cancel non-PENDING request', function () use ($login, $orgAdminId, $cancelRequestId, $reqService, $denied) {
    $login($orgAdminId, 'org_admin');
    $denied(fn () => $reqService->cancel($cancelRequestId, 'PENDING'));
});

// TEST 9: Central staff reviews and approves CREATE request
$test('Central staff approves CREATE request and user account is created', function () use ($login, $centralAdminId, $createRequestId, $reqService, $pdo, $assert) {
    $login($centralAdminId, 'central_admin');
    $reqService->decide($createRequestId, 'APPROVED', 'Identity and recruitment documentation verified.', 'PENDING');

    $q = $pdo->prepare('SELECT status, executed_at, target_user_id FROM iam_requests WHERE id=?');
    $q->execute([$createRequestId]);
    $req = $q->fetch();
    $assert($req['status'] === 'APPROVED', 'Status should be APPROVED');
    $assert($req['executed_at'] !== null, 'executed_at must be populated');
    $assert($req['target_user_id'] !== null, 'target_user_id must be populated with created user ID');

    // Verify user was created in users table
    $u = $pdo->prepare('SELECT * FROM users WHERE id=?');
    $u->execute([$req['target_user_id']]);
    $user = $u->fetch();
    $assert($user['username'] === 'alice.kamara', 'Created username should match');
    $assert($user['status'] === 'ACTIVE', 'Created user should be ACTIVE');

    // Verify employment profile was created
    $e = $pdo->prepare('SELECT * FROM user_employment_profiles WHERE user_id=?');
    $e->execute([$req['target_user_id']]);
    $emp = $e->fetch();
    $assert($emp['employee_number'] === 'EMP-ALICE-01', 'Employee number should match');
    $assert($emp['employment_status'] === 'ACTIVE', 'Employment status should be ACTIVE');
});

// TEST 10: Org admin submits a SUSPEND request
$suspendRequestId = 0;
$test('Org admin submits SUSPEND request for staff member', function () use ($login, $orgAdminId, $inst2, $staffMemberId, $reqService, $pdo, $assert, &$suspendRequestId) {
    $login($orgAdminId, 'org_admin');
    $suspendRequestId = $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'SUSPEND',
        'target_user_id' => $staffMemberId,
        'justification' => 'Staff member on disciplinary inquiry; temporary suspension requested.',
    ]);
    $assert($suspendRequestId > 0);
});

// TEST 11: Non-central user cannot approve request
$test('Non-central user cannot approve requests', function () use ($login, $staffMemberId, $suspendRequestId, $reqService, $denied) {
    $login($staffMemberId, 'staff_member');
    $denied(fn () => $reqService->decide($suspendRequestId, 'APPROVED', 'Attempting unauthorized approval', 'PENDING'));
});

// TEST 12: Central staff approves SUSPEND request
$test('Central staff approves SUSPEND request and user account is suspended', function () use ($login, $centralAdminId, $suspendRequestId, $staffMemberId, $reqService, $pdo, $assert) {
    $login($centralAdminId, 'central_admin');
    $reqService->decide($suspendRequestId, 'APPROVED', 'Suspension approved pending disciplinary inquiry.', 'PENDING');

    $q = $pdo->prepare('SELECT status FROM users WHERE id=?');
    $q->execute([$staffMemberId]);
    $assert($q->fetchColumn() === 'SUSPENDED', 'Target user must be SUSPENDED');
});

// TEST 13: Org admin submits REACTIVATE request and central staff rejects it
$test('Central staff rejects a request with recorded review notes', function () use ($login, $orgAdminId, $centralAdminId, $inst2, $staffMemberId, $reqService, $pdo, $assert) {
    $login($orgAdminId, 'org_admin');
    $reactivateId = $reqService->submit([
        'institution_id' => $inst2,
        'request_type' => 'REACTIVATE',
        'target_user_id' => $staffMemberId,
        'justification' => 'Requesting early reactivation before review completes.',
    ]);

    $login($centralAdminId, 'central_admin');
    $reqService->decide($reactivateId, 'REJECTED', 'Reactivation denied until inquiry report is submitted.', 'PENDING');

    $q = $pdo->prepare('SELECT status, review_notes FROM iam_requests WHERE id=?');
    $q->execute([$reactivateId]);
    $row = $q->fetch();
    $assert($row['status'] === 'REJECTED', 'Status must be REJECTED');
    $assert(str_contains($row['review_notes'], 'inquiry report'), 'Review notes must be preserved');

    // Staff status should still be SUSPENDED
    $u = $pdo->prepare('SELECT status FROM users WHERE id=?');
    $u->execute([$staffMemberId]);
    $assert($u->fetchColumn() === 'SUSPENDED', 'Target user must remain SUSPENDED');
});

// TEST 14: Stale transition guard
$test('Stale transition fails safely if expected status does not match', function () use ($login, $centralAdminId, $createRequestId, $reqService, $denied) {
    $login($centralAdminId, 'central_admin');
    $denied(fn () => $reqService->decide($createRequestId, 'APPROVED', 'Attempting stale approval', 'PENDING'));
});

// TEST 15: Details query includes audit history
$test('Request details returns record and audit history', function () use ($login, $centralAdminId, $createRequestId, $reqService, $assert) {
    $login($centralAdminId, 'central_admin');
    $details = $reqService->details($createRequestId);
    $assert(!empty($details['request']), 'Request data should be present');
    $assert(!empty($details['history']), 'Audit history should be present');
    $assert($details['can_review'] === false, 'Cannot review already approved request');
});

// TEST 16: Central staff creates access-review campaign
$test('Central administrator creates access-review campaign', function () use ($login, $centralAdminId, $orgAdminId, $inst2, $revService, $pdo, $assert) {
    $login($centralAdminId, 'central_admin');
    $count = $revService->createCampaign([
        'campaign_name' => 'Q3 2026 Facility Audit',
        'institution_id' => $inst2,
        'reviewer_id' => $orgAdminId,
        'due_date' => date('Y-m-d', strtotime('+30 days')),
    ]);
    $assert($count > 0, 'Campaign must create at least 1 review record');

    $q = $pdo->prepare('SELECT COUNT(*) FROM access_reviews WHERE campaign_name=?');
    $q->execute(['Q3 2026 Facility Audit']);
    $assert((int) $q->fetchColumn() === $count, 'Review records count must match');
});

// TEST 17: Access review captures roles and permissions snapshot
$test('Access review captures role and permissions snapshot', function () use ($pdo, $assert) {
    $q = $pdo->prepare('SELECT `current_role`, current_permissions FROM access_reviews WHERE campaign_name=? LIMIT 1');
    $q->execute(['Q3 2026 Facility Audit']);
    $row = $q->fetch();
    $assert(!empty($row['current_role']), 'Role snapshot should be present');
    $assert(!empty($row['current_permissions']), 'Permissions snapshot should be present');
});

// TEST 18: Non-central staff cannot create review campaigns
$test('Non-central staff cannot create review campaigns', function () use ($login, $staffMemberId, $inst2, $orgAdminId, $revService, $denied) {
    $login($staffMemberId, 'staff_member');
    $denied(fn () => $revService->createCampaign([
        'campaign_name' => 'Unauthorized Campaign',
        'institution_id' => $inst2,
        'reviewer_id' => $orgAdminId,
        'due_date' => date('Y-m-d', strtotime('+30 days')),
    ]));
});

// TEST 19: Assigned reviewer records CONFIRMED decision
$reviewId = 0;
$test('Assigned reviewer records CONFIRMED decision', function () use ($login, $orgAdminId, $revService, $pdo, $assert, &$reviewId) {
    $login($orgAdminId, 'org_admin');
    $q = $pdo->prepare("SELECT id FROM access_reviews WHERE reviewer_id=? AND decision='PENDING' LIMIT 1");
    $q->execute([$orgAdminId]);
    $reviewId = (int) $q->fetchColumn();
    $assert($reviewId > 0, 'Must have at least one pending review');

    $revService->recordDecision($reviewId, 'CONFIRMED', 'Access privileges are appropriate for role duties.');

    $check = $pdo->prepare('SELECT decision, decision_notes, decided_at FROM access_reviews WHERE id=?');
    $check->execute([$reviewId]);
    $row = $check->fetch();
    $assert($row['decision'] === 'CONFIRMED', 'Decision must be CONFIRMED');
    $assert($row['decided_at'] !== null, 'decided_at must be populated');
});

// TEST 20: Non-assigned reviewer cannot record decision
$test('Non-assigned user cannot record decision on review', function () use ($login, $staffMemberId, $reviewId, $revService, $denied) {
    $login($staffMemberId, 'staff_member');
    $denied(fn () => $revService->recordDecision($reviewId, 'REVOKE_REQUESTED', 'Unauthorized decision attempt'));
});

// TEST 21: Cannot record decision on already decided review
$test('Cannot record decision on already decided review', function () use ($login, $orgAdminId, $reviewId, $revService, $denied) {
    $login($orgAdminId, 'org_admin');
    $denied(fn () => $revService->recordDecision($reviewId, 'CONFIRMED', 'Attempting double decision'));
});

// TEST 22: Assigned reviewer records REVOKE_REQUESTED decision
$test('Assigned reviewer records REVOKE_REQUESTED decision', function () use ($login, $orgAdminId, $revService, $pdo, $assert) {
    $login($orgAdminId, 'org_admin');
    $q = $pdo->prepare("SELECT id FROM access_reviews WHERE reviewer_id=? AND decision='PENDING' LIMIT 1");
    $q->execute([$orgAdminId]);
    $secondReviewId = (int) $q->fetchColumn();
    if ($secondReviewId > 0) {
        $revService->recordDecision($secondReviewId, 'REVOKE_REQUESTED', 'Employee transferred to different facility; revoke current access.');
        $check = $pdo->prepare('SELECT decision FROM access_reviews WHERE id=?');
        $check->execute([$secondReviewId]);
        $assert($check->fetchColumn() === 'REVOKE_REQUESTED', 'Decision must be REVOKE_REQUESTED');
    }
});

// TEST 23: Audit logs recorded for IAM governance actions
$test('Audit log records created for IAM requests and access reviews', function () use ($pdo, $assert) {
    $events = $pdo->query("SELECT DISTINCT event_type FROM audit_logs WHERE event_type LIKE 'IAM_REQUEST%' OR event_type LIKE 'ACCESS_REVIEW%'")
        ->fetchAll(PDO::FETCH_COLUMN);

    $assert(in_array('IAM_REQUEST_CREATED', $events, true), 'IAM_REQUEST_CREATED should be logged');
    $assert(in_array('IAM_REQUEST_APPROVED', $events, true), 'IAM_REQUEST_APPROVED should be logged');
    $assert(in_array('IAM_REQUEST_CANCELLED', $events, true), 'IAM_REQUEST_CANCELLED should be logged');
    $assert(in_array('ACCESS_REVIEW_CAMPAIGN_CREATED', $events, true), 'ACCESS_REVIEW_CAMPAIGN_CREATED should be logged');
    $assert(in_array('ACCESS_REVIEW_DECIDED', $events, true), 'ACCESS_REVIEW_DECIDED should be logged');
});

// TEST 24: Notifications created for workflow events
$test('In-system notifications sent for IAM request events', function () use ($pdo, $assert) {
    $notifTypes = $pdo->query("SELECT DISTINCT notification_type FROM notifications WHERE notification_type IN ('IAM_REQUEST', 'ACCESS_REVIEW')")
        ->fetchAll(PDO::FETCH_COLUMN);
    $assert(in_array('IAM_REQUEST', $notifTypes, true), 'IAM_REQUEST notification should exist');
    $assert(in_array('ACCESS_REVIEW', $notifTypes, true), 'ACCESS_REVIEW notification should exist');
});

// TEST 25: canAccessGovernance helper method
$test('canAccessGovernance accurately identifies governance actors', function () use ($centralAdminId, $orgAdminId, $staffMemberId, $assert) {
    $assert(IamRequestService::canAccessGovernance($centralAdminId) === true, 'Central admin should have access');
    $assert(IamRequestService::canAccessGovernance($orgAdminId) === true, 'Org admin should have access');
});

echo "\n--- IAM Governance Test Summary ---\n";
echo "Passed: {$pass}, Failed: {$fail}\n";
if ($fail > 0) exit(1);
