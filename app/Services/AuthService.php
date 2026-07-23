<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use EasyHelp\Core\Session;

final class AuthService
{
    public function attempt(string $identifier, string $password, string $ip, string $agent): bool
    {
        $pdo = Database::connection();
        $query = $pdo->prepare(
            'SELECT id,username,password_hash,first_name,last_name,status,locked_until
             FROM users WHERE deleted_at IS NULL
             AND (LOWER(username)=LOWER(:u) OR LOWER(email)=LOWER(:e)) LIMIT 1'
        );
        $query->execute(['u' => trim($identifier), 'e' => trim($identifier)]);
        $user = $query->fetch();
        if ($user && $user['status'] === 'LOCKED') {
            $pdo->prepare('UPDATE users SET status="ACTIVE",failed_login_count=0,locked_until=NULL WHERE id=:id AND locked_until<=NOW()')
                ->execute(['id' => $user['id']]);
            $query->execute(['u' => trim($identifier), 'e' => trim($identifier)]);
            $user = $query->fetch();
        }        $candidateHash = is_array($user) ? $user['password_hash'] : '$2y$10$cHpl4b/lWX8aD37s0XyhVOoXAWFIupZWJv.Mw2IQ28YkbnxxLN/bK';
        $passwordMatches = password_verify($password, $candidateHash);
        $success = is_array($user) && $user['status'] === 'ACTIVE' && $passwordMatches;
        $key = (string) Config::get('security.audit_hash_key', 'local-development-key');
        $attempt = $pdo->prepare(
            'INSERT INTO login_attempts(user_id,attempted_identifier_hash,ip_address_hash,user_agent_hash,was_successful,failure_reason)
             VALUES(:uid,:ih,:ip,:ua,:ok,:reason)'
        );
        $attempt->execute([
            'uid' => $user['id'] ?? null,
            'ih' => hash_hmac('sha256', strtolower(trim($identifier)), $key),
            'ip' => hash_hmac('sha256', $ip, $key),
            'ua' => hash_hmac('sha256', $agent, $key),
            'ok' => $success ? 1 : 0,
            'reason' => $success ? null : 'INVALID_CREDENTIALS_OR_STATUS',
        ]);
        if (!$success) {
            if ($user && in_array($user['status'], ['ACTIVE','LOCKED'], true)) {
                $pdo->prepare(
                    'UPDATE users SET failed_login_count=failed_login_count+1,
                     status=IF(failed_login_count+1>=5,"LOCKED",status),
                     locked_until=IF(failed_login_count+1>=5,DATE_ADD(NOW(),INTERVAL 15 MINUTE),locked_until)
                     WHERE id=:id'
                )->execute(['id' => $user['id']]);
            }
            return false;
        }
        $pdo->prepare('UPDATE users SET failed_login_count=0,locked_until=NULL,last_login_at=NOW() WHERE id=:id')
            ->execute(['id' => $user['id']]);
        $permissions = new PermissionService();
        Session::regenerate();
        Session::put('auth', [
            'user_id'=>(int)$user['id'],
            'username'=>$user['username'],
            'display_name'=>trim($user['first_name'].' '.$user['last_name']),
            'permissions'=>$permissions->forUser((int)$user['id']),
            'scopes'=>$permissions->scopesForUser((int)$user['id']),
        ]);
        $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,action,outcome,summary) VALUES(:id,"USER_LOGIN","login","SUCCESS","User logged in.")')
            ->execute(['id' => $user['id']]);
        return true;
    }

    public static function check(): bool
    {
        return is_array(Session::get('auth')) && isset(Session::get('auth')['user_id']);
    }

    public static function user(): ?array
    {
        return self::check() ? Session::get('auth') : null;
    }

    public static function can(string $permission): bool
    {
        return self::check() && in_array($permission, self::user()['permissions'], true);
    }

    public function logout(): void
    {
        $user = self::user();
        if ($user) {
            Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,action,outcome,summary) VALUES(:id,"USER_LOGOUT","logout","SUCCESS","User logged out.")')
                ->execute(['id' => $user['user_id']]);
        }
        Session::destroy();
    }
}
