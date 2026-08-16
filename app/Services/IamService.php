<?php

declare(strict_types=1);

namespace EasyHelp\Services;

use DomainException;
use EasyHelp\Core\Database;
use Throwable;

final class IamService
{
    public function createDepartment(array $data, int $actorId): int
    {
        $pdo = Database::connection();
        $parent = (int) ($data['parent_department_id'] ?? 0);
        if ($parent > 0) {
            $this->assertBelongs('organization_departments', $parent, (int) $data['institution_id']);
        }
        $query = $pdo->prepare('INSERT INTO organization_departments
            (institution_id,parent_department_id,code,name,description,status)
            VALUES(:institution,:parent,:code,:name,:description,"ACTIVE")');
        $query->execute([
            'institution' => $data['institution_id'], 'parent' => $parent ?: null,
            'code' => $data['code'], 'name' => trim($data['name']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
        ]);
        $id = (int) $pdo->lastInsertId();
        $this->audit($actorId, 'IAM_DEPARTMENT_CREATED', 'organization_departments', $id, 'Organization department created.');
        return $id;
    }

    public function createPosition(array $data, int $actorId): int
    {
        $department = (int) ($data['department_id'] ?? 0);
        if ($department > 0) {
            $this->assertBelongs('organization_departments', $department, (int) $data['institution_id']);
        }
        $pdo = Database::connection();
        $query = $pdo->prepare('INSERT INTO organization_positions
            (institution_id,department_id,code,title,description,status)
            VALUES(:institution,:department,:code,:title,:description,"ACTIVE")');
        $query->execute([
            'institution' => $data['institution_id'], 'department' => $department ?: null,
            'code' => $data['code'], 'title' => trim($data['title']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
        ]);
        $id = (int) $pdo->lastInsertId();
        $this->audit($actorId, 'IAM_POSITION_CREATED', 'organization_positions', $id, 'Organization position created.');
        return $id;
    }

    public function saveEmployment(array $data, int $actorId): void
    {
        $user = (int) $data['user_id'];
        $institution = (int) $data['institution_id'];
        $department = (int) ($data['department_id'] ?? 0);
        $position = (int) ($data['position_id'] ?? 0);
        $supervisor = (int) ($data['supervisor_user_id'] ?? 0);
        if ($department > 0) $this->assertBelongs('organization_departments', $department, $institution);
        if ($position > 0) $this->assertBelongs('organization_positions', $position, $institution);
        if ($supervisor === $user) throw new DomainException('A user cannot supervise their own employment profile.');
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('INSERT INTO user_employment_profiles
                (user_id,institution_id,department_id,position_id,supervisor_user_id,employee_number,employment_status,employment_started_on,employment_ended_on,created_by)
                VALUES(:user,:institution,:department,:position,:supervisor,:employee,:status,:started,:ended,:actor)
                ON DUPLICATE KEY UPDATE institution_id=VALUES(institution_id),department_id=VALUES(department_id),position_id=VALUES(position_id),
                supervisor_user_id=VALUES(supervisor_user_id),employee_number=VALUES(employee_number),employment_status=VALUES(employment_status),
                employment_started_on=VALUES(employment_started_on),employment_ended_on=VALUES(employment_ended_on),updated_at=CURRENT_TIMESTAMP');
            $query->execute([
                'user'=>$user,'institution'=>$institution,'department'=>$department?:null,'position'=>$position?:null,
                'supervisor'=>$supervisor?:null,'employee'=>trim($data['employee_number']),'status'=>$data['employment_status'],
                'started'=>$data['employment_started_on']?:null,'ended'=>$data['employment_ended_on']?:null,'actor'=>$actorId,
            ]);
            $accountStatus = match ($data['employment_status']) {
                'ACTIVE' => 'ACTIVE', 'SUSPENDED', 'ON_LEAVE' => 'SUSPENDED', 'TERMINATED' => 'DISABLED'
            };
            $pdo->prepare('UPDATE users SET institution_id=:institution,status=:status,failed_login_count=0,locked_until=NULL WHERE id=:user AND deleted_at IS NULL')
                ->execute(['institution'=>$institution,'status'=>$accountStatus,'user'=>$user]);
            $this->audit($actorId, 'IAM_EMPLOYMENT_UPDATED', 'users', $user, 'Employment profile and account eligibility updated.');
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    public function assignOrganizationAdministrator(int $institutionId, int $userId, int $actorId): void
    {
        $pdo = Database::connection();
        $check = $pdo->prepare('SELECT COUNT(*) FROM user_employment_profiles WHERE user_id=:user AND institution_id=:institution AND employment_status="ACTIVE"');
        $check->execute(['user'=>$userId,'institution'=>$institutionId]);
        if ((int) $check->fetchColumn() !== 1) throw new DomainException('Organization administrators require active employment in that organization.');
        $pdo->prepare('INSERT INTO organization_administrators(institution_id,user_id,assigned_by,revoked_at)
            VALUES(:institution,:user,:actor,NULL) ON DUPLICATE KEY UPDATE assigned_by=VALUES(assigned_by),assigned_at=CURRENT_TIMESTAMP,revoked_at=NULL')
            ->execute(['institution'=>$institutionId,'user'=>$userId,'actor'=>$actorId]);
        $this->audit($actorId, 'IAM_ORGANIZATION_ADMIN_ASSIGNED', 'users', $userId, 'Organization administrator assignment activated.');
    }

    private function assertBelongs(string $table, int $id, int $institutionId): void
    {
        if (!in_array($table, ['organization_departments', 'organization_positions'], true)) throw new DomainException('Invalid IAM entity.');
        $query = Database::connection()->prepare("SELECT COUNT(*) FROM {$table} WHERE id=:id AND institution_id=:institution AND status=\"ACTIVE\"");
        $query->execute(['id'=>$id,'institution'=>$institutionId]);
        if ((int) $query->fetchColumn() !== 1) throw new DomainException('The selected IAM item does not belong to the organization.');
    }

    private function audit(int $actor, string $event, string $entity, int $identifier, string $summary): void
    {
        Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES(:actor,:event,:entity,:identifier,"update","SUCCESS",:summary)')
            ->execute(['actor'=>$actor,'event'=>$event,'entity'=>$entity,'identifier'=>(string)$identifier,'summary'=>$summary]);
    }
}
