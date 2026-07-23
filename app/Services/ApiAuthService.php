<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;

final class ApiAuthService
{
    public function authenticate(string $authorization):?array
    {
        if(!preg_match('/^Bearer\s+(\S+)$/i',trim($authorization),$match))return null;
        $token=$match[1];if(!preg_match('/^eha_[A-Za-z0-9_-]{43}$/',$token))return null;
        $q=Database::connection()->prepare('SELECT t.id token_id,t.api_client_id,c.government_agency_id,c.rate_limit_per_minute,c.client_identifier,c.name client_name
            FROM api_tokens t JOIN api_clients c ON c.id=t.api_client_id WHERE t.token_prefix=:prefix AND t.token_hash=:hash
            AND t.status="ACTIVE" AND t.expires_at>NOW() AND c.status="ACTIVE" LIMIT 1');
        $q->execute(['prefix'=>substr($token,0,12),'hash'=>hash('sha256',$token)]);$context=$q->fetch();if(!$context)return null;
        $q=Database::connection()->prepare('SELECT s.name FROM api_client_scopes cs JOIN api_scopes s ON s.id=cs.api_scope_id WHERE cs.api_client_id=:client AND s.is_active=1');
        $q->execute(['client'=>$context['api_client_id']]);$context['scopes']=$q->fetchAll(\PDO::FETCH_COLUMN);return$context;
    }
    public function isRateLimited(array$context):bool
    {
        $q=Database::connection()->prepare('SELECT COUNT(*) FROM api_access_logs WHERE api_client_id=:client AND requested_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)');
        $q->execute(['client'=>$context['api_client_id']]);return(int)$q->fetchColumn()>=(int)$context['rate_limit_per_minute'];
    }
    public function touch(array$context):void
    {
        $pdo=Database::connection();$pdo->prepare('UPDATE api_tokens SET last_used_at=NOW() WHERE id=:id')->execute(['id'=>$context['token_id']]);
        $pdo->prepare('UPDATE api_clients SET last_used_at=NOW() WHERE id=:id')->execute(['id'=>$context['api_client_id']]);
    }
}
