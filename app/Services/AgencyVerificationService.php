<?php
declare(strict_types=1);

namespace EasyHelp\Services;

use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use PDO;
use Throwable;

final class AgencyVerificationService
{
    public function agencies(array $scope): array
    {
        if ($scope === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($scope), '?'));
        $query = Database::connection()->prepare(
            "SELECT ga.id,i.name,i.code FROM government_agencies ga
             JOIN institutions i ON i.id=ga.institution_id
             WHERE ga.id IN ({$marks}) AND ga.status='ACTIVE' AND i.status='ACTIVE' ORDER BY i.name"
        );
        $query->execute(array_values(array_map('intval', $scope)));
        return $query->fetchAll();
    }

    public function verify(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) $data['government_agency_id'];
        if (!in_array($agencyId, array_map('intval', $agencyScope), true)) {
            throw new \DomainException('The selected agency is outside your assigned scope.');
        }
        $number = strtoupper(trim((string) $data['certificate_number']));
        $pdo = Database::connection();
        $query = $pdo->prepare(
            'SELECT c.id,c.certificate_number,c.certificate_type,c.status,c.issue_date,
             COALESCE(br.registration_date,dr.registration_date) registration_date,
             COALESCE(bc.first_name,dc.first_name) first_name,
             COALESCE(bc.last_name,dc.last_name) last_name
             FROM certificates c
             LEFT JOIN birth_records br ON br.id=c.birth_record_id
             LEFT JOIN citizens bc ON bc.id=br.child_citizen_id
             LEFT JOIN death_records dr ON dr.id=c.death_record_id
             LEFT JOIN citizens dc ON dc.id=dr.deceased_citizen_id
             WHERE c.certificate_number=:number LIMIT 1'
        );
        $query->execute(['number' => $number]);
        $certificate = $query->fetch() ?: null;
        $outcome = !$certificate ? 'NOT_FOUND' : match ($certificate['status']) {
            'ACTIVE' => 'VALID',
            'REVOKED' => 'REVOKED',
            default => 'INVALID',
        };
        $key = (string) Config::get('security.audit_hash_key', 'local-development-key');
        $pdo->beginTransaction();
        try {
            $log = $pdo->prepare(
                'INSERT INTO certificate_verifications
                 (certificate_id,government_agency_id,requested_by_user_id,verification_channel,
                  request_reference,purpose,outcome,requester_ip_hash,user_agent_hash)
                 VALUES(:certificate,:agency,:user,"AGENCY_PORTAL",:reference,:purpose,:outcome,:ip,:agent)'
            );
            $log->execute([
                'certificate' => $certificate['id'] ?? null,
                'agency' => $agencyId,
                'user' => $userId,
                'reference' => trim((string) ($data['request_reference'] ?? '')) ?: null,
                'purpose' => trim((string) $data['purpose']),
                'outcome' => $outcome,
                'ip' => hash_hmac('sha256', $ip, $key),
                'agent' => hash_hmac('sha256', $agent, $key),
            ]);
            $verificationId = (int) $pdo->lastInsertId();
            $pdo->prepare(
                'INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                 VALUES(:user,"AGENCY_VERIFICATION","certificate_verifications",:id,"verify",:outcome,
                 "Agency certificate verification performed.")'
            )->execute(['user' => $userId, 'id' => (string) $verificationId, 'outcome' => $outcome === 'VALID' ? 'SUCCESS' : 'FAILURE']);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
        if (!$certificate) {
            return ['outcome' => 'NOT_FOUND'];
        }
        return [
            'outcome' => $outcome,
            'certificate_number' => $certificate['certificate_number'],
            'certificate_type' => $certificate['certificate_type'],
            'certificate_status' => $certificate['status'],
            'limited_name' => $certificate['first_name'].' '.mb_substr((string) $certificate['last_name'], 0, 1).'.',
            'registration_date' => $certificate['registration_date'],
            'issue_date' => $certificate['issue_date'],
        ];
    }

    public function history(int $userId, array $agencyScope, bool $allAgencyUsers): array
    {
        if ($agencyScope === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($agencyScope), '?'));
        $sql = "SELECT cv.id,cv.government_agency_id,i.name agency_name,u.username,
                cv.request_reference,cv.purpose,cv.outcome,cv.verified_at,c.certificate_number
                FROM certificate_verifications cv
                JOIN government_agencies ga ON ga.id=cv.government_agency_id
                JOIN institutions i ON i.id=ga.institution_id
                JOIN users u ON u.id=cv.requested_by_user_id
                LEFT JOIN certificates c ON c.id=cv.certificate_id
                WHERE cv.verification_channel='AGENCY_PORTAL' AND cv.government_agency_id IN ({$marks})";
        $params = array_values(array_map('intval', $agencyScope));
        if (!$allAgencyUsers) {
            $sql .= ' AND cv.requested_by_user_id=?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY cv.verified_at DESC LIMIT 100';
        $query = Database::connection()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
}
