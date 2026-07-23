<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Database;
use Throwable;

final class BirthService
{
    public function createDraft(array $data,int $userId,array $scopes): int
    {
        $district=(int)$data['district_id'];$facility=(int)($data['health_facility_id']??0)?:null;
        $this->assertScope($district,$facility,$scopes);
        $pdo=Database::connection();$pdo->beginTransaction();
        try {
            $informant=$pdo->prepare('INSERT INTO informants(first_name,last_name,relationship_to_subject,phone,email,address_line)
                VALUES(:first,:last,:relationship,:phone,:email,:address)');
            $informant->execute(['first'=>trim($data['informant_first_name']),'last'=>trim($data['informant_last_name']),
                'relationship'=>trim($data['informant_relationship']),'phone'=>trim($data['informant_phone']??'')?:null,
                'email'=>trim($data['informant_email']??'')?:null,'address'=>trim($data['informant_address']??'')?:null]);
            $informantId=(int)$pdo->lastInsertId();
            $mother=$this->createParent($pdo,$data,'mother',$userId);
            $father=$this->createParent($pdo,$data,'father',$userId);
            $number='BNOT-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $q=$pdo->prepare('INSERT INTO birth_notifications(notification_number,health_facility_id,district_id,chiefdom_id,town_id,
                child_first_name,child_middle_name,child_last_name,child_sex,birth_date,birth_time,place_of_birth,birth_type,
                mother_citizen_id,father_citizen_id,informant_id,status,submitted_by)
                VALUES(:number,:facility,:district,:chiefdom,:town,:first,:middle,:last,:sex,:birth_date,:birth_time,:place,:birth_type,
                :mother,:father,:informant,"DRAFT",:user)');
            $q->execute(['number'=>$number,'facility'=>$facility,'district'=>$district,'chiefdom'=>$data['chiefdom_id']?:null,'town'=>$data['town_id']?:null,
                'first'=>trim($data['child_first_name']??'')?:null,'middle'=>trim($data['child_middle_name']??'')?:null,'last'=>trim($data['child_last_name']??'')?:null,
                'sex'=>$data['child_sex'],'birth_date'=>$data['birth_date'],'birth_time'=>$data['birth_time']?:null,'place'=>trim($data['place_of_birth']),
                'birth_type'=>$data['birth_type']??'SINGLE','mother'=>$mother,'father'=>$father,'informant'=>$informantId,'user'=>$userId]);
            $id=(int)$pdo->lastInsertId();$this->audit($pdo,$userId,'BIRTH_NOTIFICATION_CREATED','birth_notifications',$id,'Birth notification draft created.');
            $pdo->commit();return $id;
        }catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function submit(int $id,int $userId,array $scopes): void
    {
        $pdo=Database::connection();$row=$this->notification($id);$this->assertScope((int)$row['district_id'],$row['health_facility_id']?(int)$row['health_facility_id']:null,$scopes);
        if($row['status']!=='DRAFT')throw new \DomainException('Only draft notifications can be submitted.');
        $pdo->beginTransaction();
        try{$pdo->prepare('UPDATE birth_notifications SET status="SUBMITTED",submitted_at=NOW() WHERE id=:id AND status="DRAFT"')->execute(['id'=>$id]);
            $this->audit($pdo,$userId,'BIRTH_NOTIFICATION_SUBMITTED','birth_notifications',$id,'Birth notification submitted for review.');$pdo->commit();
        }catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function accept(int $id,int $userId,array $scopes): int
    {
        $pdo=Database::connection();$row=$this->notification($id);$this->assertDistrict((int)$row['district_id'],$scopes);
        if($row['status']!=='SUBMITTED')throw new \DomainException('Only submitted notifications can be accepted.');
        $pdo->beginTransaction();
        try {
            $childNumber='EH-CIT-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
            $pdo->prepare('INSERT INTO citizens(citizen_number,first_name,middle_name,last_name,sex,date_of_birth,district_id,chiefdom_id,town_id,created_by)
                VALUES(:number,:first,:middle,:last,:sex,:dob,:district,:chiefdom,:town,:user)')
                ->execute(['number'=>$childNumber,'first'=>$row['child_first_name']?:'Not Yet Named','middle'=>$row['child_middle_name'],
                    'last'=>$row['child_last_name']?:'Not Yet Recorded','sex'=>$row['child_sex'],'dob'=>$row['birth_date'],
                    'district'=>$row['district_id'],'chiefdom'=>$row['chiefdom_id'],'town'=>$row['town_id'],'user'=>$userId]);
            $child=(int)$pdo->lastInsertId();$registration='BREG-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
            $pdo->prepare('INSERT INTO birth_records(registration_number,birth_notification_id,child_citizen_id,mother_citizen_id,father_citizen_id,
                informant_id,district_id,chiefdom_id,town_id,health_facility_id,birth_date,birth_time,place_of_birth,birth_type,
                registration_date,status,registrar_id)
                VALUES(:number,:notification,:child,:mother,:father,:informant,:district,:chiefdom,:town,:facility,:dob,:time,:place,:type,CURDATE(),"UNDER_REVIEW",:registrar)')
                ->execute(['number'=>$registration,'notification'=>$id,'child'=>$child,'mother'=>$row['mother_citizen_id'],'father'=>$row['father_citizen_id'],
                    'informant'=>$row['informant_id'],'district'=>$row['district_id'],'chiefdom'=>$row['chiefdom_id'],'town'=>$row['town_id'],
                    'facility'=>$row['health_facility_id'],'dob'=>$row['birth_date'],'time'=>$row['birth_time'],'place'=>$row['place_of_birth'],
                    'type'=>$row['birth_type'],'registrar'=>$userId]);
            $record=(int)$pdo->lastInsertId();
            foreach ([$row['mother_citizen_id'], $row['father_citizen_id']] as $parentId) {
                if ($parentId) {
                    $pdo->prepare('INSERT IGNORE INTO citizen_relationships(citizen_id,related_citizen_id,relationship_type,created_by)
                        VALUES(:child,:parent,"PARENT",:user)')->execute(['child'=>$child,'parent'=>$parentId,'user'=>$userId]);
                }
            }
            $pdo->prepare('UPDATE birth_notifications SET status="ACCEPTED" WHERE id=:id')->execute(['id'=>$id]);
            $pdo->prepare('INSERT INTO approval_history(birth_record_id,action,from_status,to_status,comments,acted_by)
                VALUES(:record,"REVIEW_STARTED","SUBMITTED","UNDER_REVIEW","District review completed.",:user)')
                ->execute(['record'=>$record,'user'=>$userId]);
            $this->audit($pdo,$userId,'BIRTH_REGISTRATION_CREATED','birth_records',$record,'Birth registration created for national review.');
            $pdo->commit();return $record;
        }catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function decide(int $recordId,string $action,string $reason,int $userId): void
    {
        $pdo=Database::connection();$q=$pdo->prepare('SELECT * FROM birth_records WHERE id=:id FOR UPDATE');$pdo->beginTransaction();
        try{$q->execute(['id'=>$recordId]);$row=$q->fetch();if(!$row||$row['status']!=='UNDER_REVIEW')throw new \DomainException('This registration is not awaiting review.');
            $status=['approve'=>'APPROVED','reject'=>'REJECTED','correction'=>'CORRECTION_REQUESTED'][$action];
            $sql=$status==='APPROVED'?'UPDATE birth_records SET status="APPROVED",approved_by=:user,approved_at=NOW(),rejection_reason=NULL WHERE id=:id':
                'UPDATE birth_records SET status=:status,rejection_reason=:reason WHERE id=:id';
            $u=$pdo->prepare($sql);$params=$status==='APPROVED'?['user'=>$userId,'id'=>$recordId]:['status'=>$status,'reason'=>trim($reason),'id'=>$recordId];$u->execute($params);
            $historyAction=['approve'=>'APPROVED','reject'=>'REJECTED','correction'=>'CORRECTION_REQUESTED'][$action];
            $pdo->prepare('INSERT INTO approval_history(birth_record_id,action,from_status,to_status,comments,acted_by)
                VALUES(:record,:action,"UNDER_REVIEW",:status,:comments,:user)')
                ->execute(['record'=>$recordId,'action'=>$historyAction,'status'=>$status,'comments'=>trim($reason)?:'Approved.','user'=>$userId]);
            $this->audit($pdo,$userId,'BIRTH_REGISTRATION_'.$status,'birth_records',$recordId,'Birth registration review decision recorded.');$pdo->commit();
        }catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    private function notification(int $id): array
    {
        $q=Database::connection()->prepare('SELECT * FROM birth_notifications WHERE id=:id');$q->execute(['id'=>$id]);$row=$q->fetch();
        if(!$row)throw new \DomainException('Birth notification not found.');return $row;
    }
    private function createParent(\PDO $pdo,array $data,string $prefix,int $user): ?int
    {
        $first=trim((string)($data[$prefix.'_first_name']??''));$last=trim((string)($data[$prefix.'_last_name']??''));
        if($first===''&&$last==='')return null;
        if($first===''||$last==='')throw new \DomainException(ucfirst($prefix).' requires both first and last name.');
        $pdo->prepare('INSERT INTO citizens(citizen_number,first_name,last_name,sex,date_of_birth_precision,status,created_by)
            VALUES(:number,:first,:last,:sex,"UNKNOWN","ACTIVE",:user)')
            ->execute(['number'=>'EH-CIT-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5))),'first'=>$first,'last'=>$last,
                'sex'=>$prefix==='mother'?'FEMALE':'MALE','user'=>$user]);return(int)$pdo->lastInsertId();
    }
    private function assertScope(int $district,?int $facility,array $scopes): void
    {
        if(($scopes['districts']??[])!==[]&&!in_array($district,$scopes['districts'],true))throw new \DomainException('District is outside your assignment.');
        if(($scopes['health_facilities']??[])!==[]&&($facility===null||!in_array($facility,$scopes['health_facilities'],true)))throw new \DomainException('Health facility is outside your assignment.');
    }
    private function assertDistrict(int $district,array $scopes): void
    {
        if(($scopes['districts']??[])!==[]&&!in_array($district,$scopes['districts'],true))throw new \DomainException('District is outside your assignment.');
    }
    private function audit(\PDO $pdo,int $user,string $event,string $entity,int $id,string $summary): void
    {
        $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES(:user,:event,:entity,:id,"workflow","SUCCESS",:summary)')
            ->execute(['user'=>$user,'event'=>$event,'entity'=>$entity,'id'=>(string)$id,'summary'=>$summary]);
    }
}
