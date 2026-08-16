<?php
declare(strict_types=1);
namespace EasyHelp\Services;

use EasyHelp\Core\Database;

final class PermissionService
{
    public function forUser(int $userId): array
    {
        $statement = Database::connection()->prepare(
            'SELECT DISTINCT p.name FROM permissions p
             JOIN role_permissions rp ON rp.permission_id=p.id
             JOIN user_roles ur ON ur.role_id=rp.role_id
             JOIN users u ON u.id=ur.user_id
             WHERE ur.user_id=:id AND u.status="ACTIVE" AND u.deleted_at IS NULL
             ORDER BY p.name'
        );
        $statement->execute(['id' => $userId]);
        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function scopesForUser(int $userId): array
    {
        return [
            'districts' => $this->scope('user_districts', 'district_id', $userId),
            'health_facilities' => $this->scope('user_health_facilities', 'health_facility_id', $userId),
            'government_agencies' => $this->scope('user_government_agencies', 'government_agency_id', $userId),
            'organizations' => $this->employmentOrganizations($userId),
        ];
    }

    private function employmentOrganizations(int $userId): array
    {
        $statement = Database::connection()->prepare('SELECT institution_id FROM user_employment_profiles WHERE user_id=:id AND employment_status="ACTIVE"');
        $statement->execute(['id' => $userId]);
        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }
    private function scope(string $table, string $column, int $userId): array
    {
        $allowed = ['user_districts'=>'district_id','user_health_facilities'=>'health_facility_id','user_government_agencies'=>'government_agency_id'];
        if (($allowed[$table] ?? null) !== $column) {
            throw new \InvalidArgumentException('Invalid scope.');
        }
        $statement = Database::connection()->prepare("SELECT {$column} FROM {$table} WHERE user_id=:id");
        $statement->execute(['id' => $userId]);
        return array_map('intval', $statement->fetchAll(\PDO::FETCH_COLUMN));
    }
}

