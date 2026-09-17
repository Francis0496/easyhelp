<?php

declare(strict_types=1);

namespace EasyHelp\Services;

use DomainException;
use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use EasyHelp\Core\Session;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class MfaService
{
    public static function code(string $secret, int $counter): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($secret) as $char) {
            $n = strpos($alphabet, $char);
            if ($n === false) throw new InvalidArgumentException('Invalid authenticator secret.');
            $bits .= str_pad(decbin($n), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $key .= chr((int) bindec($byte));
        }
        $hash = hash_hmac('sha1', pack('N2', intdiv($counter, 4294967296), $counter % 4294967296), $key, true);
        $offset = ord($hash[19]) & 15;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;
        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function key(): string
    {
        $key = (string) Config::get('security.mfa_key', '');
        $decoded = base64_decode($key, true);
        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('MFA encryption key has not been configured.');
        }
        return $decoded;
    }

    public function enrollment(int $user): ?string
    {
        $pdo = Database::connection();
        $q = $pdo->prepare('SELECT * FROM user_mfa WHERE user_id=?');
        $q->execute([$user]);
        $row = $q->fetch();
        if ($row && $row['confirmed_at']) return null;
        if ($row) return $this->decrypt($row['secret_encrypted']);

        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($secret, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false) throw new RuntimeException('Unable to secure authenticator secret.');
        $pdo->prepare('INSERT INTO user_mfa(user_id,secret_encrypted) VALUES(?,?)')
            ->execute([$user, base64_encode($iv . $tag . $encrypted)]);
        return $secret;
    }

    private function decrypt(string $encrypted): string
    {
        $raw = base64_decode($encrypted, true);
        if ($raw === false) throw new RuntimeException('Invalid authenticator configuration.');
        $value = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($value === false) throw new RuntimeException('Unable to read authenticator configuration.');
        return $value;
    }

    public function verify(int $user, string $code): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM user_mfa WHERE user_id=? FOR UPDATE');
            $q->execute([$user]);
            $row = $q->fetch();
            if (!$row || ($row['locked_until'] && strtotime($row['locked_until']) > time())) {
                $pdo->rollBack();
                return false;
            }

            $counter = intdiv(time(), 30);
            $matched = null;
            if (preg_match('/^[0-9]{6}$/D', $code)) {
                for ($i = -1; $i <= 1; $i++) {
                    if ($counter + $i > (int) $row['last_counter']
                        && hash_equals(self::code($this->decrypt($row['secret_encrypted']), $counter + $i), $code)) {
                        $matched = $counter + $i;
                        break;
                    }
                }
            }

            if ($matched === null) {
                $attempts = $row['locked_until'] && strtotime($row['locked_until']) <= time() ? 1 : (int) $row['failed_attempts'] + 1;
                $pdo->prepare('UPDATE user_mfa SET failed_attempts=?,locked_until=? WHERE user_id=?')
                    ->execute([$attempts, $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null, $user]);
            } else {
                $wasFirstConfirmation = ($row['confirmed_at'] === null);
                $pdo->prepare('UPDATE user_mfa SET confirmed_at=COALESCE(confirmed_at,NOW()),last_counter=?,failed_attempts=0,locked_until=NULL WHERE user_id=?')
                    ->execute([$matched, $user]);

                // On initial enrollment confirmation, generate recovery codes if none exist
                if ($wasFirstConfirmation) {
                    $codes = $this->generateRecoveryCodes($user);
                    Session::put('mfa_recovery_codes', $codes);
                }
            }

            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,action,outcome,summary) VALUES(?,"MFA_VERIFICATION","verify",?,"Authenticator challenge processed.")')
                ->execute([$user, $matched === null ? 'FAILURE' : 'SUCCESS']);

            $pdo->commit();
            return $matched !== null;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function generateRecoveryCodes(int $userId): array
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM user_mfa_recovery_codes WHERE user_id=?')->execute([$userId]);
        $codes = [];
        $insert = $pdo->prepare('INSERT INTO user_mfa_recovery_codes(user_id,code_hash) VALUES(?,?)');
        for ($i = 0; $i < 8; $i++) {
            $code = strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
            $codes[] = $code;
            $insert->execute([$userId, hash('sha256', $code)]);
        }
        return $codes;
    }

    public function verifyRecoveryCode(int $userId, string $code): bool
    {
        $clean = strtoupper(trim($code));
        if (!preg_match('/^[A-F0-9]{4}-[A-F0-9]{4}$/i', $clean)) {
            return false;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $hash = hash('sha256', $clean);
            $q = $pdo->prepare('SELECT id FROM user_mfa_recovery_codes WHERE user_id=:user AND code_hash=:hash AND used_at IS NULL FOR UPDATE');
            $q->execute(['user' => $userId, 'hash' => $hash]);
            $codeId = $q->fetchColumn();

            if (!$codeId) {
                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,action,outcome,summary) VALUES(?,"MFA_RECOVERY","verify","FAILURE","Invalid MFA recovery code attempted.")')
                    ->execute([$userId]);
                $pdo->commit();
                return false;
            }

            $pdo->prepare('UPDATE user_mfa_recovery_codes SET used_at=NOW() WHERE id=:id')
                ->execute(['id' => $codeId]);

            $pdo->prepare('UPDATE user_mfa SET failed_attempts=0,locked_until=NULL WHERE user_id=:user')
                ->execute(['user' => $userId]);

            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,action,outcome,summary) VALUES(?,"MFA_RECOVERY","verify","SUCCESS","MFA recovery code successfully used.")')
                ->execute([$userId]);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function resetMfa(int $targetUserId, int $actorId): void
    {
        if (!AuthService::can('users.create') && !AuthService::can('users.suspend')) {
            throw new DomainException('Permission required to reset MFA.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM user_mfa_recovery_codes WHERE user_id=?')->execute([$targetUserId]);
            $pdo->prepare('DELETE FROM user_mfa WHERE user_id=?')->execute([$targetUserId]);

            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                VALUES(:actor,"USER_MFA_RESET","users",:target,"reset","SUCCESS","Administrative reset of user MFA.")')
                ->execute(['actor' => $actorId, 'target' => (string) $targetUserId]);

            (new NotificationService())->send(
                $targetUserId,
                'MFA_RESET',
                'MFA enrollment reset',
                'An administrator has reset your authenticator enrollment. You will be prompted to re-enroll upon sign in.',
                '/profile'
            );

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function hasMfa(int $userId): bool
    {
        $pdo = Database::connection();
        $q = $pdo->prepare('SELECT COUNT(*) FROM user_mfa WHERE user_id=? AND confirmed_at IS NOT NULL');
        $q->execute([$userId]);
        return (int) $q->fetchColumn() > 0;
    }

    public function unusedRecoveryCodesCount(int $userId): int
    {
        $pdo = Database::connection();
        $q = $pdo->prepare('SELECT COUNT(*) FROM user_mfa_recovery_codes WHERE user_id=? AND used_at IS NULL');
        $q->execute([$userId]);
        return (int) $q->fetchColumn();
    }
}
