<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;
use Throwable;

final class ApiClientService
{
    public function create(array$data,int$userId):int
    {
        $agency=(int)($data['government_agency_id']??0);$name=trim((string)($data['name']??''));$rate=(int)($data['rate_limit_per_minute']??60);
        $scopes=array_values(array_unique(array_map('intval',(array)($data['scope_ids']??[]))));
        if($agency<1||mb_strlen($name)<3||$rate<1||$rate>1000||$scopes===[])throw new \DomainException('Agency, client name, rate limit, and at least one scope are required.');
        $pdo=Database::connection();$pdo->beginTransaction();
        try{$identifier='ehc_'.strtolower(bin2hex(random_bytes(8)));
            $pdo->prepare('INSERT INTO api_clients(government_agency_id,client_identifier,name,rate_limit_per_minute,created_by)VALUES(:agency,:identifier,:name,:rate,:user)')
                ->execute(['agency'=>$agency,'identifier'=>$identifier,'name'=>$name,'rate'=>$rate,'user'=>$userId]);
            $id=(int)$pdo->lastInsertId();$grant=$pdo->prepare('INSERT INTO api_client_scopes(api_client_id,api_scope_id,granted_by) SELECT :client,id,:user FROM api_scopes WHERE id=:scope AND is_active=1');
            foreach($scopes as$scope){$grant->execute(['client'=>$id,'user'=>$userId,'scope'=>$scope]);if($grant->rowCount()!==1)throw new \DomainException('An invalid API scope was selected.');}
            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,"API_CLIENT_CREATED","api_clients",:id,"create","SUCCESS","API client created.")')
                ->execute(['user'=>$userId,'id'=>(string)$id]);$pdo->commit();return$id;
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }
    public function issueToken(int$clientId,int$userId,int$days=90):string
    {
        if($days<1||$days>365)throw new \DomainException('Token lifetime must be between 1 and 365 days.');
        $pdo=Database::connection();$q=$pdo->prepare('SELECT id FROM api_clients WHERE id=:id AND status="ACTIVE"');$q->execute(['id'=>$clientId]);if(!$q->fetchColumn())throw new \DomainException('Active API client not found.');
        $token='eha_'.rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        $pdo->prepare('INSERT INTO api_tokens(api_client_id,token_prefix,token_hash,expires_at,created_by)VALUES(:client,:prefix,:hash,DATE_ADD(NOW(),INTERVAL :days DAY),:user)')
            ->execute(['client'=>$clientId,'prefix'=>substr($token,0,12),'hash'=>hash('sha256',$token),'days'=>$days,'user'=>$userId]);
        $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,"API_TOKEN_ISSUED","api_clients",:id,"issue_token","SUCCESS","API token issued; plaintext not retained.")')
            ->execute(['user'=>$userId,'id'=>(string)$clientId]);return$token;
    }
    public function revokeToken(int$tokenId,int$userId):void
    {
        $q=Database::connection()->prepare('UPDATE api_tokens SET status="REVOKED",revoked_at=NOW() WHERE id=:id AND status="ACTIVE"');$q->execute(['id'=>$tokenId]);if($q->rowCount()!==1)throw new \DomainException('Active token not found.');
        Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,"API_TOKEN_REVOKED","api_tokens",:id,"revoke","SUCCESS","API token revoked.")')->execute(['user'=>$userId,'id'=>(string)$tokenId]);
    }
}
