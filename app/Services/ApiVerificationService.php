<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;

final class ApiVerificationService
{
    public function verify(string$type,array$data):array
    {
        return match($type){
            'certificate.birth'=> $this->certificate($data,'BIRTH'),
            'certificate.death'=> $this->certificate($data,'DEATH'),
            'birth.exists'=> $this->birthExists($data),
            'birth.age'=> $this->birthAge($data),
            'death.status'=> $this->deathStatus($data),
            'relationship.parent_child'=> $this->parentChild($data),
            default=>throw new \DomainException('Unsupported verification type.'),
        };
    }
    private function certificate(array$data,string$type):array
    {
        $number=strtoupper(trim((string)($data['certificate_number']??'')));$this->purpose($data);
        if(!preg_match('/^'.($type==='BIRTH'?'B':'D').'CERT-\d{4}-[A-F0-9]{10}$/',$number))throw new \InvalidArgumentException('A valid certificate_number is required.');
        $q=Database::connection()->prepare('SELECT c.status,c.issue_date,COALESCE(br.registration_date,dr.registration_date) registration_date,
            COALESCE(bc.first_name,dc.first_name) first_name,COALESCE(bc.last_name,dc.last_name) last_name
            FROM certificates c LEFT JOIN birth_records br ON br.id=c.birth_record_id LEFT JOIN citizens bc ON bc.id=br.child_citizen_id
            LEFT JOIN death_records dr ON dr.id=c.death_record_id LEFT JOIN citizens dc ON dc.id=dr.deceased_citizen_id
            WHERE c.certificate_number=:number AND c.certificate_type=:type LIMIT 1');
        $q->execute(['number'=>$number,'type'=>$type]);$row=$q->fetch();if(!$row)return['verified'=>false,'outcome'=>'NOT_FOUND'];
        return['verified'=>$row['status']==='ACTIVE','outcome'=>$row['status']==='ACTIVE'?'VALID':$row['status'],
            'certificate_type'=>$type,'certificate_number'=>$number,'holder_name'=>$row['first_name'].' '.mb_substr((string)$row['last_name'],0,1).'.',
            'registration_date'=>$row['registration_date'],'issue_date'=>$row['issue_date']];
    }
    private function birthExists(array$data):array
    {
        $this->purpose($data);$number=trim((string)($data['registration_number']??''));if($number==='')throw new \InvalidArgumentException('registration_number is required.');
        $q=Database::connection()->prepare('SELECT 1 FROM birth_records WHERE registration_number=:number AND status IN("APPROVED","CERTIFICATE_ISSUED")');$q->execute(['number'=>$number]);
        $exists=(bool)$q->fetchColumn();return['verified'=>$exists,'outcome'=>$exists?'MATCH':'NOT_FOUND'];
    }
    private function birthAge(array$data):array
    {
        $this->purpose($data);$number=trim((string)($data['registration_number']??''));$claimed=(string)($data['claimed_date_of_birth']??'');
        if($number===''||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$claimed))throw new \InvalidArgumentException('registration_number and claimed_date_of_birth are required.');
        $q=Database::connection()->prepare('SELECT birth_date FROM birth_records WHERE registration_number=:number AND status IN("APPROVED","CERTIFICATE_ISSUED")');$q->execute(['number'=>$number]);$actual=$q->fetchColumn();
        return['verified'=>$actual!==false&&$actual===$claimed,'outcome'=>$actual===false?'NOT_FOUND':($actual===$claimed?'MATCH':'NO_MATCH')];
    }
    private function deathStatus(array$data):array
    {
        $this->purpose($data);$identifier=trim((string)($data['national_id_number']??''));if($identifier==='')throw new \InvalidArgumentException('national_id_number is required.');
        $q=Database::connection()->prepare('SELECT is_deceased FROM citizens WHERE national_id_number=:identifier LIMIT 1');$q->execute(['identifier'=>$identifier]);$value=$q->fetchColumn();
        return['verified'=>$value!==false,'outcome'=>$value===false?'NOT_FOUND':'MATCH','recorded_deceased'=>$value===false?null:(bool)$value];
    }
    private function parentChild(array$data):array
    {
        $this->purpose($data);$parent=trim((string)($data['parent_national_id']??''));$child=trim((string)($data['child_national_id']??''));
        if($parent===''||$child==='')throw new \InvalidArgumentException('parent_national_id and child_national_id are required.');
        $q=Database::connection()->prepare('SELECT 1 FROM citizen_relationships r JOIN citizens p ON p.id=r.citizen_id JOIN citizens c ON c.id=r.related_citizen_id
            WHERE p.national_id_number=:parent AND c.national_id_number=:child AND r.relationship_type IN("PARENT","MOTHER","FATHER") LIMIT 1');
        $q->execute(['parent'=>$parent,'child'=>$child]);$match=(bool)$q->fetchColumn();return['verified'=>$match,'outcome'=>$match?'MATCH':'NO_MATCH'];
    }
    private function purpose(array$data):void
    {
        $purpose=trim((string)($data['purpose']??''));if(mb_strlen($purpose)<10||mb_strlen($purpose)>255)throw new \InvalidArgumentException('purpose must be between 10 and 255 characters.');
    }
}
