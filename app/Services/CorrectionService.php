<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;
use Throwable;

final class CorrectionService
{
    private const FIELDS=['birth'=>['birth_date','birth_time','place_of_birth','birth_type'],'death'=>['death_date','death_time','place_of_death','residence','cause_details']];

    public function request(string$type,int$record,string$reason,array$changes,int$user,array$scopes):int
    {
        $type=strtolower($type);$field=(string)array_key_first($changes);$value=$changes[$field]??null;
        if(!isset(self::FIELDS[$type])||!in_array($field,self::FIELDS[$type],true))throw new \DomainException('Correction field is not permitted.');
        $table=$type.'_records';$column=$type.'_record_id';$pdo=Database::connection();$q=$pdo->prepare("SELECT district_id,status,{$field} current_value FROM {$table} WHERE id=:id");$q->execute(['id'=>$record]);$row=$q->fetch();
        if(!$row)throw new \DomainException('Registration not found.');if(($scopes['districts']??[])!==[]&&!in_array((int)$row['district_id'],array_map('intval',$scopes['districts']),true))throw new \DomainException('Registration is outside your district assignment.');
        if(!in_array($row['status'],['APPROVED','CERTIFICATE_ISSUED','ARCHIVED'],true))throw new \DomainException('Only approved registrations can be corrected.');
        if((string)$row['current_value']===(string)$value)throw new \DomainException('The proposed value is unchanged.');
        $pending=$pdo->prepare("SELECT COUNT(*) FROM registration_corrections WHERE {$column}=:record AND status IN('REQUESTED','UNDER_REVIEW')");$pending->execute(['record'=>$record]);if((int)$pending->fetchColumn()>0)throw new \DomainException('A correction request is already pending for this registration.');
        $pdo->beginTransaction();
        try{$pdo->prepare("INSERT INTO registration_corrections({$column},requested_by,reason,requested_changes)VALUES(:record,:user,:reason,:changes)")
                ->execute(['record'=>$record,'user'=>$user,'reason'=>trim($reason),'changes'=>json_encode([$field=>$value],JSON_THROW_ON_ERROR)]);
            $id=(int)$pdo->lastInsertId();$pdo->prepare("INSERT INTO approval_history({$column},action,from_status,to_status,comments,acted_by)VALUES(:record,'CORRECTION_REQUESTED',:from_status,:to_status,:comments,:user)")
                ->execute(['record'=>$record,'from_status'=>$row['status'],'to_status'=>$row['status'],'comments'=>trim($reason),'user'=>$user]);
            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,"REGISTRATION_CORRECTION_REQUESTED","registration_corrections",:id,"request","SUCCESS","Controlled correction requested.")')
                ->execute(['user'=>$user,'id'=>(string)$id]);$pdo->commit();
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
        (new NotificationService())->sendToPermission($type.'s.approve','CORRECTION_REQUESTED','Correction review required',ucfirst($type).' registration correction #'.$id.' awaits review.','/corrections/'.$id);
        return$id;
    }

    public function decide(int$id,string$action,string$notes,int$reviewer):void
    {
        $pdo=Database::connection();$pdo->beginTransaction();
        try{$q=$pdo->prepare('SELECT * FROM registration_corrections WHERE id=:id FOR UPDATE');$q->execute(['id'=>$id]);$correction=$q->fetch();if(!$correction||$correction['status']!=='REQUESTED')throw new \DomainException('Pending correction request not found.');
            $type=$correction['birth_record_id']?'birth':'death';$record=(int)($correction[$type.'_record_id']);$table=$type.'_records';$changes=json_decode($correction['requested_changes'],true,8,JSON_THROW_ON_ERROR);$field=(string)array_key_first($changes);
            if(!in_array($field,self::FIELDS[$type],true))throw new \DomainException('Stored correction field is not permitted.');
            if($action==='reject'){$pdo->prepare("UPDATE registration_corrections SET status='REJECTED',reviewed_by=:reviewer,reviewed_at=NOW(),review_notes=:notes WHERE id=:id")->execute(['reviewer'=>$reviewer,'notes'=>$notes,'id'=>$id]);}
            elseif($action==='approve'){
                $certificateColumn=$type.'_record_id';$active=$pdo->prepare("SELECT COUNT(*) FROM certificates WHERE {$certificateColumn}=:record AND status='ACTIVE'");$active->execute(['record'=>$record]);if((int)$active->fetchColumn()>0)throw new \DomainException('Revoke the active certificate before applying this correction.');
                $before=$pdo->prepare("SELECT {$field},version_number,status FROM {$table} WHERE id=:record FOR UPDATE");$before->execute(['record'=>$record]);$old=$before->fetch();if(!$old)throw new \DomainException('Registration no longer exists.');
                $pdo->prepare("UPDATE {$table} SET {$field}=:value,version_number=version_number+1 WHERE id=:record")->execute(['value'=>$changes[$field],'record'=>$record]);
                $pdo->prepare("UPDATE registration_corrections SET status='APPLIED',reviewed_by=:reviewer,reviewed_at=NOW(),review_notes=:notes,applied_at=NOW() WHERE id=:id")->execute(['reviewer'=>$reviewer,'notes'=>$notes,'id'=>$id]);
                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary,before_data,after_data)VALUES(:user,"REGISTRATION_CORRECTION_APPLIED","registration_corrections",:id,"apply","SUCCESS","Approved correction applied.",:before,:after)')
                    ->execute(['user'=>$reviewer,'id'=>(string)$id,'before'=>json_encode([$field=>$old[$field],'version_number'=>$old['version_number']],JSON_THROW_ON_ERROR),'after'=>json_encode([$field=>$changes[$field],'version_number'=>(int)$old['version_number']+1],JSON_THROW_ON_ERROR)]);
            }else throw new \DomainException('Invalid correction decision.');
            if($action==='reject')$pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)VALUES(:user,"REGISTRATION_CORRECTION_REJECTED","registration_corrections",:id,"reject","SUCCESS","Correction request rejected.")')->execute(['user'=>$reviewer,'id'=>(string)$id]);
            $pdo->commit();
        }catch(Throwable$e){$pdo->rollBack();throw$e;}
        (new NotificationService())->send((int)$correction['requested_by'],'CORRECTION_DECIDED','Correction request decided','Correction #'.$id.' was '.($action==='approve'?'approved and applied.':'rejected.'),'/corrections/'.$id);
    }

    public function list(array$districtScope,bool$national):array
    {
        $sql='SELECT rc.*,COALESCE(br.registration_number,dr.registration_number) registration_number,COALESCE(br.district_id,dr.district_id) district_id,
            CONCAT(u.first_name," ",u.last_name) requester_name FROM registration_corrections rc LEFT JOIN birth_records br ON br.id=rc.birth_record_id
            LEFT JOIN death_records dr ON dr.id=rc.death_record_id JOIN users u ON u.id=rc.requested_by';
        if(!$national&&$districtScope!==[])$sql.=' WHERE COALESCE(br.district_id,dr.district_id) IN('.implode(',',array_map('intval',$districtScope)).')';$sql.=' ORDER BY rc.created_at DESC LIMIT 100';return Database::connection()->query($sql)->fetchAll();
    }
    public function details(int$id,array$scope,bool$national):array
    {
        $q=Database::connection()->prepare('SELECT rc.*,COALESCE(br.registration_number,dr.registration_number) registration_number,COALESCE(br.district_id,dr.district_id) district_id,
            CONCAT(u.first_name," ",u.last_name) requester_name FROM registration_corrections rc LEFT JOIN birth_records br ON br.id=rc.birth_record_id LEFT JOIN death_records dr ON dr.id=rc.death_record_id JOIN users u ON u.id=rc.requested_by WHERE rc.id=:id');
        $q->execute(['id'=>$id]);$row=$q->fetch();if(!$row)throw new \DomainException('Correction not found.');if(!$national&&$scope!==[]&&!in_array((int)$row['district_id'],array_map('intval',$scope),true))throw new \DomainException('Correction is outside your district assignment.');$row['changes']=json_decode($row['requested_changes'],true);return$row;
    }
}
