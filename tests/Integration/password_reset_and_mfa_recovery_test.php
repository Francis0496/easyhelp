<?php
declare(strict_types=1);
require dirname(__DIR__) . '/Support/isolated_database.php';

use EasyHelp\Core\{Config, Csrf, Database, Session};
use EasyHelp\Services\{AuthService, MfaService, PasswordResetService, PermissionService};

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

// Configure MFA key for isolated test runner
$mfaKey = base64_encode(random_bytes(32));
$cfg = Config::all();
$cfg['security']['mfa_key'] = $mfaKey;
Config::load($cfg);

// 1. Setup institutions and test users
$instId = (int) $pdo->query("SELECT id FROM institutions WHERE code='EH-NATIONAL'")->fetchColumn();

// Super Administrator
$superAdminPassword = password_hash('SuperSecretPass123!', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
    ->execute(['super_admin_pwd', 'superpwd@example.test', $superAdminPassword, 'Super', 'Admin', $instId]);
$superAdminId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$superAdminId, 'super_administrator']);
$pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$superAdminId, $instId, 'EMP-SUPER-PWD']);

// Target Test User
$userPassword = password_hash('InitialPass123!', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'ACTIVE')")
    ->execute(['john.doe', 'john.doe@example.test', $userPassword, 'John', 'Doe', $instId]);
$targetUserId = (int) $pdo->lastInsertId();
$pdo->prepare('INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE name=?')->execute([$targetUserId, 'district_registrar']);
$pdo->prepare("INSERT INTO user_employment_profiles(user_id,institution_id,employee_number,employment_status) VALUES(?,?,?,'ACTIVE')")
    ->execute([$targetUserId, $instId, 'EMP-JOHN-01']);

// Inactive User
$pdo->prepare("INSERT INTO users(username,email,password_hash,first_name,last_name,institution_id,status) VALUES(?,?,?,?,?,?,'SUSPENDED')")
    ->execute(['inactive.user', 'inactive@example.test', $userPassword, 'Inactive', 'User', $instId]);
$inactiveUserId = (int) $pdo->lastInsertId();

$login = static function (int $id, string $username = 'user'): void {
    $permService = new PermissionService();
    Session::put('auth', [
        'user_id' => $id,
        'username' => $username,
        'display_name' => 'User ' . $id,
        'permissions' => $permService->forUser($id),
        'scopes' => $permService->scopesForUser($id),
    ]);
};

$pwdService = new PasswordResetService();
$mfaService = new MfaService();

// TEST 1: Migration 006 repeatability
$test('Migration 006 can be reapplied without error', function () use ($pdo, $assert) {
    $sql = file_get_contents(EASYHELP_ROOT . '/database/migrations/006_mfa_recovery_codes.sql');
    $pdo->exec($sql);
    $assert(true);
});

// TEST 2: Request reset for non-existent user returns null
$test('Requesting reset for non-existent user returns null (prevents enumeration)', function () use ($pwdService, $assert) {
    $token = $pwdService->requestReset('nobody@example.test', '127.0.0.1');
    $assert($token === null, 'Token should be null for non-existent user');
});

// TEST 3: Request reset for inactive user returns null
$test('Requesting reset for inactive user returns null', function () use ($pwdService, $assert) {
    $token = $pwdService->requestReset('inactive.user', '127.0.0.1');
    $assert($token === null, 'Token should be null for inactive user');
});

// TEST 4: Request reset for valid user creates token in DB
$resetToken1 = '';
$test('Requesting reset for valid user generates 64-char token and stores SHA-256 hash', function () use ($pwdService, $pdo, $targetUserId, $assert, &$resetToken1) {
    $resetToken1 = $pwdService->requestReset('john.doe', '192.168.1.100');
    $assert($resetToken1 !== null && strlen($resetToken1) === 64, 'Token must be 64-char hex string');

    $q = $pdo->prepare('SELECT * FROM password_reset_tokens WHERE user_id=? AND used_at IS NULL');
    $q->execute([$targetUserId]);
    $row = $q->fetch();
    $assert($row !== false, 'Token record must exist in database');
    $assert($row['token_hash'] === hash('sha256', $resetToken1), 'Stored hash must match SHA-256 of token');
    $assert(strtotime($row['expires_at']) > time(), 'Token must have future expiration');
});

// TEST 5: Generating a new token invalidates previous token
$resetToken2 = '';
$test('Generating a subsequent reset token invalidates previous unused token', function () use ($pwdService, $pdo, $targetUserId, $resetToken1, $assert, &$resetToken2) {
    $resetToken2 = $pwdService->requestReset('john.doe@example.test', '192.168.1.101');
    $assert($resetToken2 !== $resetToken1, 'New token should differ from previous token');

    // Previous token should now have used_at populated
    $oldHash = hash('sha256', $resetToken1);
    $q = $pdo->prepare('SELECT used_at FROM password_reset_tokens WHERE token_hash=?');
    $q->execute([$oldHash]);
    $assert($q->fetchColumn() !== null, 'Previous token must be marked as used');

    // New token must be active
    $newHash = hash('sha256', $resetToken2);
    $q2 = $pdo->prepare('SELECT used_at FROM password_reset_tokens WHERE token_hash=?');
    $q2->execute([$newHash]);
    $assert($q2->fetchColumn() === null, 'New token must remain unconsumed');
});

// TEST 6: validateToken validates active token
$test('validateToken returns user details for valid token', function () use ($pwdService, $resetToken2, $targetUserId, $assert) {
    $record = $pwdService->validateToken($resetToken2);
    $assert($record !== null, 'Token should be valid');
    $assert((int) $record['user_id'] === $targetUserId, 'User ID should match');
    $assert($record['username'] === 'john.doe', 'Username should match');
});

// TEST 7: validateToken rejects malformed token
$test('validateToken rejects malformed or fabricated token', function () use ($pwdService, $assert) {
    $assert($pwdService->validateToken('not-a-valid-token') === null);
    $assert($pwdService->validateToken(bin2hex(random_bytes(32))) === null);
});

// TEST 8: validateToken rejects expired token
$test('validateToken rejects expired token', function () use ($pwdService, $pdo, $resetToken2, $assert) {
    $newHash = hash('sha256', $resetToken2);
    $pdo->prepare("UPDATE password_reset_tokens SET expires_at=DATE_SUB(NOW(), INTERVAL 10 MINUTE) WHERE token_hash=?")
        ->execute([$newHash]);

    $assert($pwdService->validateToken($resetToken2) === null, 'Expired token must return null');

    // Restore expiry for completion test
    $pdo->prepare("UPDATE password_reset_tokens SET expires_at=DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE token_hash=?")
        ->execute([$newHash]);
});

// TEST 9: completeReset rejects short passwords
$test('completeReset enforces minimum 12-character password policy', function () use ($pwdService, $resetToken2, $denied) {
    $denied(fn () => $pwdService->completeReset($resetToken2, 'Short1!', '127.0.0.1'));
});

// TEST 10: completeReset successfully updates password and marks token used
$test('completeReset updates password, clears lockouts, and consumes token', function () use ($pwdService, $pdo, $resetToken2, $targetUserId, $assert) {
    $newPassword = 'BrandNewSecurePassword2026!';
    $pwdService->completeReset($resetToken2, $newPassword, '127.0.0.1');

    // Verify user password hash was updated
    $q = $pdo->prepare('SELECT password_hash, password_changed_at, failed_login_count, locked_until FROM users WHERE id=?');
    $q->execute([$targetUserId]);
    $u = $q->fetch();
    $assert(password_verify($newPassword, $u['password_hash']), 'New password must verify with password_hash');
    $assert($u['password_changed_at'] !== null, 'password_changed_at must be populated');
    $assert((int) $u['failed_login_count'] === 0, 'failed_login_count must be reset');
    $assert($u['locked_until'] === null, 'locked_until must be null');

    // Verify token is marked used
    $t = $pdo->prepare('SELECT used_at FROM password_reset_tokens WHERE token_hash=?');
    $t->execute([hash('sha256', $resetToken2)]);
    $assert($t->fetchColumn() !== null, 'Token must be marked used');
});

// TEST 11: Token cannot be reused after completion
$test('Token cannot be reused a second time', function () use ($pwdService, $resetToken2, $denied) {
    $denied(fn () => $pwdService->completeReset($resetToken2, 'AnotherNewPassword123!', '127.0.0.1'));
});

// TEST 12: Audit log records PASSWORD_RESET events
$test('Audit log records PASSWORD_RESET_REQUESTED and PASSWORD_RESET_COMPLETED', function () use ($pdo, $assert) {
    $events = $pdo->query("SELECT DISTINCT event_type FROM audit_logs WHERE event_type LIKE 'PASSWORD_RESET%'")->fetchAll(PDO::FETCH_COLUMN);
    $assert(in_array('PASSWORD_RESET_REQUESTED', $events, true), 'PASSWORD_RESET_REQUESTED should be logged');
    $assert(in_array('PASSWORD_RESET_COMPLETED', $events, true), 'PASSWORD_RESET_COMPLETED should be logged');
});

// TEST 13: MFA enrollment generation
$mfaSecret = '';
$test('MfaService enrollment creates secret and encrypted configuration', function () use ($mfaService, $targetUserId, $assert, &$mfaSecret) {
    $mfaSecret = $mfaService->enrollment($targetUserId);
    $assert(!empty($mfaSecret), 'Secret must be returned');
    $assert(strlen($mfaSecret) === 32, 'Secret must be 32 chars base32');
    $assert($mfaService->hasMfa($targetUserId) === false, 'MFA should not be confirmed yet');
});

// TEST 14: MFA confirmation generates single-use recovery codes
$recoveryCodes = [];
$test('Confirming MFA generates 8 single-use recovery codes in database', function () use ($mfaService, $targetUserId, $mfaSecret, $assert, &$recoveryCodes) {
    // Generate valid TOTP code for secret
    $counter = intdiv(time(), 30);
    $code = MfaService::code($mfaSecret, $counter);

    $ok = $mfaService->verify($targetUserId, $code);
    $assert($ok === true, 'TOTP code must verify');
    $assert($mfaService->hasMfa($targetUserId) === true, 'hasMfa should now be true');

    $recoveryCodes = Session::get('mfa_recovery_codes', []);
    $assert(count($recoveryCodes) === 8, 'Must generate exactly 8 recovery codes');
    $assert(preg_match('/^[A-F0-9]{4}-[A-F0-9]{4}$/i', $recoveryCodes[0]) === 1, 'Code format must be XXXX-XXXX');
    $assert($mfaService->unusedRecoveryCodesCount($targetUserId) === 8, 'Must have 8 unused recovery codes');
});

// TEST 15: verifyRecoveryCode rejects invalid code
$test('verifyRecoveryCode rejects invalid recovery code', function () use ($mfaService, $targetUserId, $assert) {
    $assert($mfaService->verifyRecoveryCode($targetUserId, 'FFFF-0000') === false, 'Invalid code must be rejected');
});

// TEST 16: verifyRecoveryCode accepts valid code and marks it used
$firstCode = '';
$test('verifyRecoveryCode accepts valid code and permanently consumes it', function () use ($mfaService, $targetUserId, $recoveryCodes, $assert, &$firstCode) {
    $firstCode = $recoveryCodes[0];
    $ok = $mfaService->verifyRecoveryCode($targetUserId, $firstCode);
    $assert($ok === true, 'Valid recovery code must verify');
    $assert($mfaService->unusedRecoveryCodesCount($targetUserId) === 7, 'Unused count must decrement to 7');
});

// TEST 17: Consumed recovery code cannot be reused
$test('Consumed recovery code cannot be reused', function () use ($mfaService, $targetUserId, $firstCode, $assert) {
    $assert($mfaService->verifyRecoveryCode($targetUserId, $firstCode) === false, 'Consumed code must not verify again');
});

// TEST 18: Non-administrator cannot reset MFA
$test('Non-administrator cannot reset user MFA', function () use ($login, $targetUserId, $mfaService, $denied) {
    $login($targetUserId, 'john.doe'); // district_registrar without users.suspend
    $denied(fn () => $mfaService->resetMfa($targetUserId, $targetUserId));
});

// TEST 19: Administrator resets user MFA
$test('Authorized administrator resets user MFA, clearing authenticator and recovery codes', function () use ($login, $superAdminId, $targetUserId, $mfaService, $pdo, $assert) {
    $login($superAdminId, 'super_admin_pwd');
    $mfaService->resetMfa($targetUserId, $superAdminId);

    $assert($mfaService->hasMfa($targetUserId) === false, 'hasMfa must be false after reset');
    $assert($mfaService->unusedRecoveryCodesCount($targetUserId) === 0, 'Recovery codes must be cleared');

    // Check audit logs
    $q = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE event_type='USER_MFA_RESET' AND entity_identifier=?");
    $q->execute([(string) $targetUserId]);
    $assert((int) $q->fetchColumn() > 0, 'USER_MFA_RESET audit log must be recorded');
});

// TEST 20: User can re-enroll after MFA reset
$test('User can re-enroll in MFA after administrative reset', function () use ($mfaService, $targetUserId, $assert) {
    $newSecret = $mfaService->enrollment($targetUserId);
    $assert(!empty($newSecret), 'New secret should be generated');

    $counter = intdiv(time(), 30);
    $code = MfaService::code($newSecret, $counter);
    $ok = $mfaService->verify($targetUserId, $code);
    $assert($ok === true, 'Re-enrollment verification should succeed');
    $assert($mfaService->hasMfa($targetUserId) === true, 'User should be confirmed again');
    $assert($mfaService->unusedRecoveryCodesCount($targetUserId) === 8, 'Fresh recovery codes should exist');
});

echo "\n--- Password Reset & MFA Recovery Test Summary ---\n";
echo "Passed: {$pass}, Failed: {$fail}\n";
if ($fail > 0) exit(1);
