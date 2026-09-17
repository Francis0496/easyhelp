<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\{Config,Database};
use Throwable;

final class CertificateService
{
    public function tokenFor(string$number):string
    {
        return rtrim(strtr(base64_encode(hash_hmac('sha256',$number,(string)Config::get('security.certificate_token_key'),true)),'+/','-_'),'=');
    }
    public function issue(string$type,int$recordId,int$user,?int$parent=null):int
    {
        $type=strtoupper($type);if(!in_array($type,['BIRTH','DEATH'],true))throw new \DomainException('Invalid certificate type.');
        $pdo=Database::connection();$table=$type==='BIRTH'?'birth_records':'death_records';$column=$type==='BIRTH'?'birth_record_id':'death_record_id';$pdo->beginTransaction();
        try{$q=$pdo->prepare("SELECT id,status FROM {$table} WHERE id=:id FOR UPDATE");$q->execute(['id'=>$recordId]);$record=$q->fetch();
            if(!$record||!in_array($record['status'],['APPROVED','CERTIFICATE_ISSUED'],true))throw new \DomainException('Only approved registrations can receive certificates.');
            $active=$pdo->prepare("SELECT id FROM certificates WHERE {$column}=:id AND status='ACTIVE' LIMIT 1");$active->execute(['id'=>$recordId]);
            if($active->fetchColumn()&&!$parent)throw new \DomainException('An active certificate already exists for this registration.');
            $number=($type==='BIRTH'?'BCERT':'DCERT').'-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));$token=$this->tokenFor($number);
            $pdo->prepare("INSERT INTO certificates(certificate_number,certificate_type,{$column},verification_token_hash,issue_date,issued_by,parent_certificate_id)
                VALUES(:number,:type,:record,:hash,CURDATE(),:user,:parent)")
                ->execute(['number'=>$number,'type'=>$type,'record'=>$recordId,'hash'=>hash('sha256',$token),'user'=>$user,'parent'=>$parent]);
            $id=(int)$pdo->lastInsertId();$pdo->prepare("UPDATE {$table} SET status='CERTIFICATE_ISSUED' WHERE id=:id")->execute(['id'=>$recordId]);
            $this->audit($pdo,$user,$parent?'CERTIFICATE_REISSUED':'CERTIFICATE_ISSUED',$id,$parent?'Certificate reissued.':'Certificate issued.');$pdo->commit();return$id;
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }
    public function revoke(int$id,string$reason,int$user):void
    {
        if(mb_strlen(trim($reason))<5)throw new \DomainException('A revocation reason of at least five characters is required.');
        $pdo=Database::connection();$pdo->beginTransaction();
        try{$q=$pdo->prepare("UPDATE certificates SET status='REVOKED',revoked_by=:user,revoked_at=NOW(),revocation_reason=:reason WHERE id=:id AND status='ACTIVE'");
            $q->execute(['user'=>$user,'reason'=>trim($reason),'id'=>$id]);if($q->rowCount()!==1)throw new \DomainException('Only an active certificate can be revoked.');
            $this->audit($pdo,$user,'CERTIFICATE_REVOKED',$id,'Certificate revoked.');$pdo->commit();
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }
    public function reissue(int$id,int$user):int
    {
        $pdo=Database::connection();$q=$pdo->prepare('SELECT * FROM certificates WHERE id=:id');$q->execute(['id'=>$id]);$old=$q->fetch();
        if(!$old||!in_array($old['status'],['REVOKED','ACTIVE'],true))throw new \DomainException('Certificate cannot be reissued.');
        $pdo->prepare("UPDATE certificates SET status='SUPERSEDED' WHERE id=:id")->execute(['id'=>$id]);
        return$this->issue($old['certificate_type'],(int)($old['birth_record_id']?:$old['death_record_id']),$user,$id);
    }
    public function details(int$id):array
    {
        $q=Database::connection()->prepare('SELECT c.*,COALESCE(child.first_name,deceased.first_name) first_name,
            COALESCE(child.middle_name,deceased.middle_name) middle_name,COALESCE(child.last_name,deceased.last_name) last_name,
            COALESCE(br.registration_number,dr.registration_number) registration_number,
            COALESCE(br.registration_date,dr.registration_date) registration_date,
            COALESCE(br.birth_date,dr.death_date) event_date,COALESCE(bd.name,dd.name) district
            FROM certificates c LEFT JOIN birth_records br ON br.id=c.birth_record_id LEFT JOIN citizens child ON child.id=br.child_citizen_id
            LEFT JOIN districts bd ON bd.id=br.district_id LEFT JOIN death_records dr ON dr.id=c.death_record_id
            LEFT JOIN citizens deceased ON deceased.id=dr.deceased_citizen_id LEFT JOIN districts dd ON dd.id=dr.district_id WHERE c.id=:id');
        $q->execute(['id'=>$id]);$row=$q->fetch();if(!$row)throw new \DomainException('Certificate not found.');return$row;
    }
    public function verify(string$token,string$channel='PUBLIC_WEB',string$ip='unknown',string$agent='unknown'):?array
    {
        if($channel==='PUBLIC_WEB'&&$this->publicRateLimited($ip)){$this->logVerification(null,'RATE_LIMITED',$channel,$ip,$agent);return ['rate_limited'=>true];}
        if(!preg_match('/^[A-Za-z0-9_-]{43}$/',$token)){$this->logVerification(null,'INVALID',$channel,$ip,$agent);return null;}
        $q=Database::connection()->prepare('SELECT id FROM certificates WHERE verification_token_hash=:hash');$q->execute(['hash'=>hash('sha256',$token)]);$id=$q->fetchColumn();
        if(!$id){$this->logVerification(null,'NOT_FOUND',$channel,$ip,$agent);return null;}
        $row=$this->details((int)$id);$outcome=$row['status']==='ACTIVE'?'VALID':($row['status']==='REVOKED'?'REVOKED':'INVALID');$this->logVerification((int)$id,$outcome,$channel,$ip,$agent);
        $row['limited_name']=$row['first_name'].' '.mb_substr($row['last_name'],0,1).'.';return$row;
    }
    public function createRequest(array$data):array
    {
        $errors=\EasyHelp\Validators\CertificateValidator::request($data);
        if($errors)throw new \DomainException(implode(' ',$errors));
        $number='CREQ-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));$token=rtrim(strtr(base64_encode(random_bytes(32)),'+/','-_'),'=');
        $pdo=Database::connection();$pdo->beginTransaction();
        try {
        $pdo->prepare('INSERT INTO certificate_requests(request_number,certificate_type,subject_name,registration_reference,requester_name,requester_email,
            requester_phone,relationship_to_subject,purpose,tracking_token_hash)
            VALUES(:number,:type,:subject,:reference,:name,:email,:phone,:relationship,:purpose,:hash)')
            ->execute(['number'=>$number,'type'=>$data['certificate_type'],'subject'=>trim($data['subject_name']),
                'reference'=>trim($data['registration_reference']??'')?:null,'name'=>trim($data['requester_name']),
                'email'=>trim($data['requester_email']??'')?:null,'phone'=>trim($data['requester_phone']??'')?:null,
                'relationship'=>trim($data['relationship_to_subject']),'purpose'=>trim($data['purpose']),'hash'=>hash('sha256',$token)]);
        $id=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO audit_logs(event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES("CERTIFICATE_REQUEST_CREATED","certificate_requests",:number,"request","SUCCESS","Public certificate request submitted.")')
            ->execute(['number'=>(string)$id]);
        $pdo->commit();
        } catch(Throwable $error) { $pdo->rollBack();throw $error; }
        return['request_number'=>$number,'tracking_token'=>$token];
    }
    public function track(string$token):?array
    {
        if(!preg_match('/^[A-Za-z0-9_-]{43}$/',$token))return null;
        $q=Database::connection()->prepare('SELECT r.request_number,r.certificate_type,r.status,r.created_at,r.reviewed_at,r.fulfilled_at,r.collected_at,
            CASE WHEN r.status="READY" AND (c.id IS NULL OR c.status<>"ACTIVE"
                OR COALESCE(b.status,d.status,"MISSING") NOT IN ("APPROVED","CERTIFICATE_ISSUED")) THEN 1 ELSE 0 END collection_on_hold
            FROM certificate_requests r LEFT JOIN certificates c ON c.id=r.certificate_id
            LEFT JOIN birth_records b ON b.id=r.birth_record_id LEFT JOIN death_records d ON d.id=r.death_record_id
            WHERE r.tracking_token_hash=:hash');
        $q->execute(['hash'=>hash('sha256',$token)]);return$q->fetch()?:null;
    }
    private function publicRateLimited(string$ip):bool
    {
        $hash=hash_hmac('sha256',$ip,(string)Config::get('security.audit_hash_key'));
        $q=Database::connection()->prepare("SELECT COUNT(*) FROM certificate_verifications WHERE verification_channel='PUBLIC_WEB' AND requester_ip_hash=:hash AND verified_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)");
        $q->execute(['hash'=>$hash]);return(int)$q->fetchColumn()>=20;
    }
    private function logVerification(?int$id,string$outcome,string$channel,string$ip='unknown',string$agent='unknown'):void
    {
        $key=(string)Config::get('security.audit_hash_key');
        Database::connection()->prepare('INSERT INTO certificate_verifications(certificate_id,verification_channel,outcome,requester_ip_hash,user_agent_hash)VALUES(:id,:channel,:outcome,:ip,:agent)')
            ->execute(['id'=>$id,'channel'=>$channel,'outcome'=>$outcome,'ip'=>hash_hmac('sha256',$ip,$key),'agent'=>hash_hmac('sha256',$agent,$key)]);
    }
    private function audit(\PDO$pdo,int$user,string$event,int$id,string$summary):void
    {
        $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES(:user,:event,"certificates",:id,"certificate","SUCCESS",:summary)')
            ->execute(['user'=>$user,'event'=>$event,'id'=>(string)$id,'summary'=>$summary]);
    }
}
