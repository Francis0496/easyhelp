<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Database;
use Throwable;

final class CitizenService
{
    public function candidates(string$first,string$last,?string$dob):array
    {
        $q=Database::connection()->prepare('SELECT id,citizen_number,first_name,middle_name,last_name,date_of_birth,status,
            CASE WHEN LOWER(first_name)=LOWER(:first_exact) AND LOWER(last_name)=LOWER(:last_exact) AND date_of_birth<=>:dob_exact THEN "EXACT" ELSE "POSSIBLE" END match_type
            FROM citizens WHERE (LOWER(first_name)=LOWER(:first) AND LOWER(last_name)=LOWER(:last))
            OR (SOUNDEX(first_name)=SOUNDEX(:first_sound) AND SOUNDEX(last_name)=SOUNDEX(:last_sound) AND (:dob_filter IS NULL OR date_of_birth=:dob_match))
            ORDER BY match_type,date_of_birth LIMIT 20');
        $q->execute(['first_exact'=>$first,'last_exact'=>$last,'dob_exact'=>$dob,'first'=>$first,'last'=>$last,
            'first_sound'=>$first,'last_sound'=>$last,'dob_filter'=>$dob,'dob_match'=>$dob]);
        return$q->fetchAll();
    }
    public function create(array$data,int$user,array$scopes):int
    {
        $district=(int)$data['district_id'];$this->assertDistrict($district,$scopes);
        $candidates=$this->candidates(trim($data['first_name']),trim($data['last_name']),$data['date_of_birth']?:null);
        foreach($candidates as$c)if($c['match_type']==='EXACT')throw new \DomainException('An exact citizen candidate already exists. Review the existing profile.');
        $pdo=Database::connection();$number='EH-CIT-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(5)));
        $q=$pdo->prepare('INSERT INTO citizens(citizen_number,first_name,middle_name,last_name,sex,date_of_birth,date_of_birth_precision,
            district_id,chiefdom_id,town_id,nationality,marital_status,occupation,status,created_by)
            VALUES(:number,:first,:middle,:last,:sex,:dob,:precision,:district,:chiefdom,:town,:nationality,:marital,:occupation,"ACTIVE",:user)');
        $q->execute(['number'=>$number,'first'=>trim($data['first_name']),'middle'=>trim($data['middle_name']??'')?:null,'last'=>trim($data['last_name']),
            'sex'=>$data['sex'],'dob'=>$data['date_of_birth']?:null,'precision'=>$data['date_of_birth']?'EXACT':'UNKNOWN','district'=>$district,
            'chiefdom'=>$data['chiefdom_id']?:null,'town'=>$data['town_id']?:null,'nationality'=>trim($data['nationality']??'Sierra Leonean'),
            'marital'=>$data['marital_status']?:null,'occupation'=>trim($data['occupation']??'')?:null,'user'=>$user]);
        $id=(int)$pdo->lastInsertId();$this->audit($user,'CITIZEN_CREATED','citizens',$id,'Citizen profile created.');return$id;
    }
    public function profile(int$id,array$scopes,bool$national=false):array
    {
        $q=Database::connection()->prepare('SELECT c.*,d.name district,ch.name chiefdom,t.name town FROM citizens c
            LEFT JOIN districts d ON d.id=c.district_id LEFT JOIN chiefdoms ch ON ch.id=c.chiefdom_id LEFT JOIN towns t ON t.id=c.town_id WHERE c.id=:id');
        $q->execute(['id'=>$id]);$citizen=$q->fetch();if(!$citizen)throw new \DomainException('Citizen not found.');
        if(!$national)$this->assertDistrict((int)$citizen['district_id'],$scopes);
        return$citizen;
    }
    public function addRelationship(int$citizen,int$related,string$type,?string$from,?string$to,int$user,array$scopes):void
    {
        if($citizen===$related)throw new \DomainException('A citizen cannot be related to themselves.');
        $this->profile($citizen,$scopes);$this->profile($related,$scopes);
        try{Database::connection()->prepare('INSERT INTO citizen_relationships(citizen_id,related_citizen_id,relationship_type,valid_from,valid_to,created_by)
            VALUES(:citizen,:related,:type,:from_date,:to_date,:user)')->execute(['citizen'=>$citizen,'related'=>$related,'type'=>$type,'from_date'=>$from?:null,'to_date'=>$to?:null,'user'=>$user]);
        }catch(\PDOException$e){if($e->getCode()==='23000')throw new \DomainException('This relationship already exists or is invalid.');throw$e;}
        $this->audit($user,'CITIZEN_RELATIONSHIP_CREATED','citizen_relationships',$citizen,'Citizen relationship created.');
    }
    public function requestCorrection(string$type,int$record,string$reason,array$changes,int$user,array$scopes):void
    {
        if(!in_array($type,['birth','death'],true)||mb_strlen(trim($reason))<5)throw new \DomainException('A valid record and correction reason are required.');
        $table=$type.'_records';$q=Database::connection()->prepare("SELECT district_id,status FROM {$table} WHERE id=:id");$q->execute(['id'=>$record]);$row=$q->fetch();
        if(!$row)throw new \DomainException('Registration not found.');$this->assertDistrict((int)$row['district_id'],$scopes);
        if(!in_array($row['status'],['APPROVED','CERTIFICATE_ISSUED','ARCHIVED'],true))throw new \DomainException('Controlled correction is for approved records only.');
        $column=$type.'_record_id';Database::connection()->prepare("INSERT INTO registration_corrections({$column},requested_by,reason,requested_changes)
            VALUES(:record,:user,:reason,:changes)")->execute(['record'=>$record,'user'=>$user,'reason'=>trim($reason),'changes'=>json_encode($changes,JSON_THROW_ON_ERROR)]);
        $this->audit($user,'REGISTRATION_CORRECTION_REQUESTED','registration_corrections',(int)Database::connection()->lastInsertId(),'Controlled correction requested.');
    }
    private function assertDistrict(int$id,array$scopes):void{if(($scopes['districts']??[])!==[]&&!in_array($id,$scopes['districts'],true))throw new \DomainException('Citizen is outside your district assignment.');}
    private function audit(int$user,string$event,string$entity,int$id,string$summary):void{Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,:event,:entity,:id,"manage","SUCCESS",:summary)')->execute(['user'=>$user,'event'=>$event,'entity'=>$entity,'id'=>(string)$id,'summary'=>$summary]);}
}
