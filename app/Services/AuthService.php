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
            'SELECT u.id,u.username,u.password_hash,u.first_name,u.last_name,u.status,u.locked_until,
                    e.id employment_profile_id,e.employment_status,e.employment_started_on,e.employment_ended_on,i.status institution_status
             FROM users u LEFT JOIN user_employment_profiles e ON e.user_id=u.id LEFT JOIN institutions i ON i.id=e.institution_id
             WHERE u.deleted_at IS NULL AND (LOWER(u.username)=LOWER(:u) OR LOWER(u.email)=LOWER(:e)) LIMIT 1'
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
        $employmentValid = is_array($user) && ($user['employment_profile_id'] !== null ? (
            $user['employment_status'] === 'ACTIVE' && $user['institution_status'] === 'ACTIVE'
            && ($user['employment_started_on'] === null || $user['employment_started_on'] <= date('Y-m-d'))
            && ($user['employment_ended_on'] === null || $user['employment_ended_on'] >= date('Y-m-d'))
        ) : $this->isPublicOnly((int) $user['id']));
        $success = is_array($user) && $user['status'] === 'ACTIVE' && $employmentValid && $passwordMatches;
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
        Session::put('mfa_verified', false);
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
        $auth = Session::get('auth');
        if (!is_array($auth) || !isset($auth['user_id'])) return false;
        $query = Database::connection()->prepare('SELECT u.status,u.deleted_at,u.password_changed_at,e.id profile_id,e.employment_status,e.employment_started_on,e.employment_ended_on,i.status institution_status FROM users u LEFT JOIN user_employment_profiles e ON e.user_id=u.id LEFT JOIN institutions i ON i.id=e.institution_id WHERE u.id=:id');
        $query->execute(['id'=>$auth['user_id']]);
        $row = $query->fetch();
        $eligible = $row && $row['status'] === 'ACTIVE' && $row['deleted_at'] === null;
        if ($eligible) {
            $eligible = $row['profile_id'] === null ? (new self())->isPublicOnly((int)$auth['user_id']) : (
                $row['employment_status'] === 'ACTIVE' && $row['institution_status'] === 'ACTIVE'
                && ($row['employment_started_on'] === null || $row['employment_started_on'] <= date('Y-m-d'))
                && ($row['employment_ended_on'] === null || $row['employment_ended_on'] >= date('Y-m-d'))
            );
        }
        if (!$eligible) { Session::put('auth', null); return false; }
        $permissions = new PermissionService();
        $auth['permissions'] = $permissions->forUser((int)$auth['user_id']);
        $auth['scopes'] = $permissions->scopesForUser((int)$auth['user_id']);
        Session::put('auth', $auth);
        return true;
    }

    private function isPublicOnly(int $userId): bool
    {
        $q = Database::connection()->prepare('SELECT r.name FROM roles r JOIN user_roles ur ON ur.role_id=r.id WHERE ur.user_id=:id');
        $q->execute(['id'=>$userId]);
        $roles = $q->fetchAll(\PDO::FETCH_COLUMN);
        return $roles === ['public_user'];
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
