<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Database;
use Throwable;

final class AdminService
{
    public function createUser(array $data, int $actorId): int
    {
        $pdo=Database::connection(); $pdo->beginTransaction();
        try {
            $q=$pdo->prepare('INSERT INTO users(institution_id,username,email,password_hash,first_name,last_name,phone,status,password_changed_at)
                VALUES(:institution,:username,:email,:password,:first,:last,:phone,"ACTIVE",NOW())');
            $q->execute([
                'institution'=>$data['institution_id']?:null,'username'=>trim($data['username']),
                'email'=>strtolower(trim($data['email'])),'password'=>password_hash($data['password'],PASSWORD_DEFAULT),
                'first'=>trim($data['first_name']),'last'=>trim($data['last_name']),'phone'=>trim($data['phone']??'')?:null,
            ]);
            $id=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO user_roles(user_id,role_id,assigned_by) VALUES(:user,:role,:actor)')
                ->execute(['user'=>$id,'role'=>$data['role_id'],'actor'=>$actorId]);
            $this->audit($actorId,'USER_CREATED','create','users',(string)$id,'Created fictional development user.');
            $pdo->commit(); return $id;
        } catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function setUserStatus(int $userId,string $status,int $actorId): void
    {
        if ($userId===$actorId) throw new \DomainException('You cannot change your own account status.');
        if (!in_array($status,['ACTIVE','SUSPENDED'],true)) throw new \InvalidArgumentException('Invalid account status.');
        $pdo=Database::connection(); $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET status=:status,failed_login_count=0,locked_until=NULL WHERE id=:id AND deleted_at IS NULL')
                ->execute(['status'=>$status,'id'=>$userId]);
            $this->audit($actorId,'USER_STATUS_CHANGED','update','users',(string)$userId,'Account status changed to '.$status.'.');
            $pdo->commit();
        } catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function updateRolePermissions(int $roleId,array $permissionIds,int $actorId): void
    {
        $ids=array_values(array_unique(array_filter(array_map('intval',$permissionIds),fn($id)=>$id>0)));
        $pdo=Database::connection(); $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM role_permissions WHERE role_id=:id')->execute(['id'=>$roleId]);
            $insert=$pdo->prepare('INSERT INTO role_permissions(role_id,permission_id) SELECT :role,id FROM permissions WHERE id=:permission');
            foreach($ids as $id)$insert->execute(['role'=>$roleId,'permission'=>$id]);
            $this->audit($actorId,'ROLE_PERMISSIONS_CHANGED','update','roles',(string)$roleId,'Role permission grants replaced.');
            $pdo->commit();
        } catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    public function createInstitution(array $data,int $actorId): void
    {
        $q=Database::connection()->prepare('INSERT INTO institutions(code,name,institution_type,district_id,email,status)
            VALUES(:code,:name,:type,:district,:email,"ACTIVE")');
        $q->execute(['code'=>$data['code'],'name'=>trim($data['name']),'type'=>$data['institution_type'],
            'district'=>$data['district_id']?:null,'email'=>trim($data['email']??'')?:null]);
        $this->audit($actorId,'INSTITUTION_CREATED','create','institutions',(string)Database::connection()->lastInsertId(),'Institution created.');
    }

    public function createDistrict(array $data,int $actorId): void
    {
        $q=Database::connection()->prepare('INSERT INTO districts(code,name,province) VALUES(:code,:name,:province)');
        $q->execute(['code'=>$data['code'],'name'=>trim($data['name']),'province'=>trim($data['province'])]);
        $this->audit($actorId,'DISTRICT_CREATED','create','districts',(string)Database::connection()->lastInsertId(),'District created.');
    }

    public function createChiefdom(array $data,int $actorId): void
    {
        $q=Database::connection()->prepare('INSERT INTO chiefdoms(district_id,code,name) VALUES(:district,:code,:name)');
        $q->execute(['district'=>$data['district_id'],'code'=>$data['code'],'name'=>trim($data['name'])]);
        $this->audit($actorId,'CHIEFDOM_CREATED','create','chiefdoms',(string)Database::connection()->lastInsertId(),'Chiefdom created.');
    }

    public function createFacility(array $data,int $actorId): void
    {
        $pdo=Database::connection();$pdo->beginTransaction();
        try {
            $q=$pdo->prepare('INSERT INTO institutions(code,name,institution_type,district_id,status)
                VALUES(:code,:name,"HEALTH_FACILITY",:district,"ACTIVE")');
            $q->execute(['code'=>$data['institution_code'],'name'=>trim($data['name']),'district'=>$data['district_id']]);
            $institution=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO health_facilities(institution_id,facility_code,facility_type,chiefdom_id,status)
                VALUES(:institution,:code,:type,:chiefdom,"ACTIVE")')
                ->execute(['institution'=>$institution,'code'=>$data['facility_code'],'type'=>$data['facility_type'],'chiefdom'=>$data['chiefdom_id']?:null]);
            $this->audit($actorId,'HEALTH_FACILITY_CREATED','create','health_facilities',(string)$pdo->lastInsertId(),'Health facility created.');
            $pdo->commit();
        }catch(Throwable $e){$pdo->rollBack();throw $e;}
    }

    private function audit(int $user,string $event,string $action,string $entity,string $identifier,string $summary): void
    {
        Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES(:user,:event,:entity,:identifier,:action,"SUCCESS",:summary)')
            ->execute(compact('user','event','entity','identifier','action','summary'));
    }
}

