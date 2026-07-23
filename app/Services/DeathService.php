<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Database;
use Throwable;

final class DeathService
{
    public function createDraft(array $data,int $user,array $scopes): int
    {
        $district=(int)$data['district_id'];$facility=(int)($data['health_facility_id']??0)?:null;$this->assertScope($district,$facility,$scopes);
        $pdo=Database::connection();$pdo->beginTransaction();
        try{
            $pdo->prepare('INSERT INTO informants(first_name,last_name,relationship_to_subject,phone,email,address_line)
                VALUES(:first,:last,:relationship,:phone,:email,:address)')
                ->execute(['first'=>trim($data['informant_first_name']),'last'=>trim($data['informant_last_name']),
                    'relationship'=>trim($data['informant_relationship']),'phone'=>trim($data['informant_phone']??'')?:null,
                    'email'=>trim($data['informant_email']??'')?:null,'address'=>trim($data['informant_address']??'')?:null]);
            $informant=(int)$pdo->lastInsertId();$number='DNOT-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare('INSERT INTO death_notifications(notification_number,deceased_first_name,deceased_middle_name,deceased_last_name,sex,
                date_of_birth,death_date,death_time,place_of_death,residence,district_id,chiefdom_id,town_id,health_facility_id,
                death_cause_id,cause_details,medically_certified,informant_id,status,submitted_by)
                VALUES(:number,:first,:middle,:last,:sex,:dob,:death_date,:death_time,:place,:residence,:district,:chiefdom,:town,:facility,
                :cause,:details,:medical,:informant,"DRAFT",:user)')
                ->execute(['number'=>$number,'first'=>trim($data['deceased_first_name']),'middle'=>trim($data['deceased_middle_name']??'')?:null,
                    'last'=>trim($data['deceased_last_name']),'sex'=>$data['sex'],'dob'=>$data['date_of_birth']?:null,'death_date'=>$data['death_date'],
                    'death_time'=>$data['death_time']?:null,'place'=>trim($data['place_of_death']),'residence'=>trim($data['residence']??'')?:null,
                    'district'=>$district,'chiefdom'=>$data['chiefdom_id']?:null,'town'=>$data['town_id']?:null,'facility'=>$facility,
                    'cause'=>$data['death_cause_id']?:null,'details'=>trim($data['cause_details']??'')?:null,
                    'medical'=>(int)($data['medically_certified']??0),'informant'=>$informant,'user'=>$user]);
            $id=(int)$pdo->lastInsertId();$this->audit($pdo,$user,'DEATH_NOTIFICATION_CREATED','death_notifications',$id,'Death notification draft created.');
            $pdo->commit();return$id;
        }catch(Throwable $e){$pdo->rollBack();throw$e;}
    }

    public function submit(int $id,int $user,array $scopes): void
    {
        $pdo=Database::connection();$row=$this->notification($id);$this->assertScope((int)$row['district_id'],$row['health_facility_id']?(int)$row['health_facility_id']:null,$scopes);
        if($row['status']!=='DRAFT')throw new \DomainException('Only draft notifications can be submitted.');
        $pdo->beginTransaction();try{$pdo->prepare('UPDATE death_notifications SET status="SUBMITTED",submitted_at=NOW() WHERE id=:id AND status="DRAFT"')->execute(['id'=>$id]);
            $this->audit($pdo,$user,'DEATH_NOTIFICATION_SUBMITTED','death_notifications',$id,'Death notification submitted for review.');$pdo->commit();
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }

    public function accept(int $id,int $user,array $scopes): int
    {
        $pdo=Database::connection();$row=$this->notification($id);$this->assertDistrict((int)$row['district_id'],$scopes);
        if($row['status']!=='SUBMITTED')throw new \DomainException('Only submitted notifications can be accepted.');
        $pdo->beginTransaction();try{
            $citizen='EH-CIT-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
            $pdo->prepare('INSERT INTO citizens(citizen_number,first_name,middle_name,last_name,sex,date_of_birth,date_of_birth_precision,
                district_id,chiefdom_id,town_id,status,created_by)
                VALUES(:number,:first,:middle,:last,:sex,:dob,:precision,:district,:chiefdom,:town,"ACTIVE",:user)')
                ->execute(['number'=>$citizen,'first'=>$row['deceased_first_name'],'middle'=>$row['deceased_middle_name'],'last'=>$row['deceased_last_name'],
                    'sex'=>$row['sex'],'dob'=>$row['date_of_birth'],'precision'=>$row['date_of_birth']?'EXACT':'UNKNOWN',
                    'district'=>$row['district_id'],'chiefdom'=>$row['chiefdom_id'],'town'=>$row['town_id'],'user'=>$user]);
            $citizenId=(int)$pdo->lastInsertId();$number='DREG-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
            $pdo->prepare('INSERT INTO death_records(registration_number,death_notification_id,deceased_citizen_id,informant_id,district_id,
                chiefdom_id,town_id,health_facility_id,death_cause_id,death_date,death_time,place_of_death,residence,cause_details,
                registration_date,status,registrar_id)
                VALUES(:number,:notification,:citizen,:informant,:district,:chiefdom,:town,:facility,:cause,:date,:time,:place,:residence,
                :details,CURDATE(),"UNDER_REVIEW",:registrar)')
                ->execute(['number'=>$number,'notification'=>$id,'citizen'=>$citizenId,'informant'=>$row['informant_id'],'district'=>$row['district_id'],
                    'chiefdom'=>$row['chiefdom_id'],'town'=>$row['town_id'],'facility'=>$row['health_facility_id'],'cause'=>$row['death_cause_id'],
                    'date'=>$row['death_date'],'time'=>$row['death_time'],'place'=>$row['place_of_death'],'residence'=>$row['residence'],
                    'details'=>$row['cause_details'],'registrar'=>$user]);
            $record=(int)$pdo->lastInsertId();$pdo->prepare('UPDATE death_notifications SET status="ACCEPTED" WHERE id=:id')->execute(['id'=>$id]);
            $pdo->prepare('INSERT INTO approval_history(death_record_id,action,from_status,to_status,comments,acted_by)
                VALUES(:record,"REVIEW_STARTED","SUBMITTED","UNDER_REVIEW","District review completed.",:user)')
                ->execute(['record'=>$record,'user'=>$user]);
            $this->audit($pdo,$user,'DEATH_REGISTRATION_CREATED','death_records',$record,'Death registration created for national review.');
            $pdo->commit();return$record;
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }

    public function decide(int $id,string $action,string $reason,int $user): void
    {
        $pdo=Database::connection();$pdo->beginTransaction();
        try{$q=$pdo->prepare('SELECT * FROM death_records WHERE id=:id FOR UPDATE');$q->execute(['id'=>$id]);$row=$q->fetch();
            if(!$row||$row['status']!=='UNDER_REVIEW')throw new \DomainException('This registration is not awaiting review.');
            $status=['approve'=>'APPROVED','reject'=>'REJECTED','correction'=>'CORRECTION_REQUESTED'][$action];
            if($status==='APPROVED'){
                $pdo->prepare('UPDATE death_records SET status="APPROVED",approved_by=:user,approved_at=NOW(),rejection_reason=NULL WHERE id=:id')->execute(['user'=>$user,'id'=>$id]);
                $pdo->prepare('UPDATE citizens SET status="DECEASED",deceased_at=:death WHERE id=:id')->execute(['death'=>$row['death_date'].' '.($row['death_time']?:'00:00:00'),'id'=>$row['deceased_citizen_id']]);
            }else{$pdo->prepare('UPDATE death_records SET status=:status,rejection_reason=:reason WHERE id=:id')->execute(['status'=>$status,'reason'=>trim($reason),'id'=>$id]);}
            $history=['approve'=>'APPROVED','reject'=>'REJECTED','correction'=>'CORRECTION_REQUESTED'][$action];
            $pdo->prepare('INSERT INTO approval_history(death_record_id,action,from_status,to_status,comments,acted_by)
                VALUES(:record,:action,"UNDER_REVIEW",:status,:comments,:user)')
                ->execute(['record'=>$id,'action'=>$history,'status'=>$status,'comments'=>trim($reason)?:'Approved.','user'=>$user]);
            $this->audit($pdo,$user,'DEATH_REGISTRATION_'.$status,'death_records',$id,'Death registration review decision recorded.');$pdo->commit();
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
    }

    private function notification(int$id):array{$q=Database::connection()->prepare('SELECT * FROM death_notifications WHERE id=:id');$q->execute(['id'=>$id]);$row=$q->fetch();if(!$row)throw new \DomainException('Death notification not found.');return$row;}
    private function assertScope(int$d,?int$f,array$s):void{if(($s['districts']??[])!==[]&&!in_array($d,$s['districts'],true))throw new \DomainException('District is outside your assignment.');if(($s['health_facilities']??[])!==[]&&($f===null||!in_array($f,$s['health_facilities'],true)))throw new \DomainException('Health facility is outside your assignment.');}
    private function assertDistrict(int$d,array$s):void{if(($s['districts']??[])!==[]&&!in_array($d,$s['districts'],true))throw new \DomainException('District is outside your assignment.');}
    private function audit(\PDO$p,int$u,string$e,string$t,int$id,string$s):void{$p->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:u,:e,:t,:id,"workflow","SUCCESS",:s)')->execute(['u'=>$u,'e'=>$e,'t'=>$t,'id'=>(string)$id,'s'=>$s]);}
}
