<?php

declare(strict_types=1);

namespace EasyHelp\Services;

use DomainException;
use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use Throwable;

final class PasswordResetService
{
    public function requestReset(string $identifier, string $ip): ?string
    {
        $clean = trim($identifier);
        if ($clean === '') {
            return null;
        }

        $pdo = Database::connection();
        $q = $pdo->prepare('SELECT id, username, email, status FROM users
            WHERE deleted_at IS NULL AND status="ACTIVE" AND (LOWER(username)=LOWER(:id1) OR LOWER(email)=LOWER(:id2)) LIMIT 1');
        $q->execute(['id1' => $clean, 'id2' => $clean]);
        $user = $q->fetch();

        if (!$user) {
            return null;
        }

        $userId = (int) $user['id'];
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $key = (string) Config::get('security.audit_hash_key', 'local-development-key');
        $ipHash = hash_hmac('sha256', $ip, $key);

        $pdo->beginTransaction();
        try {
            // Invalidate existing unused tokens for this user
            $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE user_id=:user AND used_at IS NULL')
                ->execute(['user' => $userId]);

            // Insert new token valid for 1 hour
            $pdo->prepare('INSERT INTO password_reset_tokens(user_id, token_hash, expires_at, requested_ip_hash)
                VALUES(:user, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR), :ip)')
                ->execute([
                    'user' => $userId,
                    'hash' => $tokenHash,
                    'ip' => $ipHash,
                ]);

            $pdo->prepare('INSERT INTO audit_logs(user_id, event_type, action, outcome, summary)
                VALUES(:user, "PASSWORD_RESET_REQUESTED", "reset_request", "SUCCESS", "Password reset token generated.")')
                ->execute(['user' => $userId]);

            (new NotificationService())->send(
                $userId,
                'SECURITY',
                'Password reset requested',
                'A password reset link was requested for your account.',
                '/profile'
            );

            $pdo->commit();
            return $token;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function validateToken(string $token): ?array
    {
        $clean = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/i', $clean)) {
            return null;
        }

        $pdo = Database::connection();
        $hash = hash('sha256', $clean);
        $q = $pdo->prepare('SELECT prt.id token_id, prt.user_id, prt.expires_at, u.username, u.email, u.first_name, u.last_name
            FROM password_reset_tokens prt
            JOIN users u ON u.id=prt.user_id
            WHERE prt.token_hash=:hash AND prt.used_at IS NULL AND prt.expires_at > NOW()
            AND u.deleted_at IS NULL AND u.status="ACTIVE" LIMIT 1');
        $q->execute(['hash' => $hash]);
        $row = $q->fetch();

        return $row ?: null;
    }

    public function completeReset(string $token, string $newPassword, string $ip): void
    {
        $tokenRecord = $this->validateToken($token);
        if (!$tokenRecord) {
            throw new DomainException('Invalid or expired password reset link. Please request a new one.');
        }

        if (mb_strlen($newPassword) < 12) {
            throw new DomainException('Password must be at least 12 characters.');
        }
        if (mb_strlen($newPassword) > 4096) {
            throw new DomainException('Password is too long.');
        }

        $userId = (int) $tokenRecord['user_id'];
        $tokenId = (int) $tokenRecord['token_id'];
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET password_hash=:hash, password_changed_at=NOW(), failed_login_count=0, locked_until=NULL WHERE id=:user')
                ->execute(['hash' => $newHash, 'user' => $userId]);

            $pdo->prepare('UPDATE password_reset_tokens SET used_at=NOW() WHERE id=:id')
                ->execute(['id' => $tokenId]);

            $pdo->prepare('INSERT INTO audit_logs(user_id, event_type, action, outcome, summary)
                VALUES(:user, "PASSWORD_RESET_COMPLETED", "reset_password", "SUCCESS", "Account password successfully reset.")')
                ->execute(['user' => $userId]);

            (new NotificationService())->send(
                $userId,
                'SECURITY',
                'Password successfully reset',
                'Your account password was successfully reset and existing lockout counters cleared.',
                '/profile'
            );

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
