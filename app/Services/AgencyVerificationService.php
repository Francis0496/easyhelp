<?php
declare(strict_types=1);

namespace EasyHelp\Services;

use DateTimeImmutable;
use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use PDO;
use Throwable;

final class AgencyVerificationService
{
    /**
     * Retrieve active government agencies for the given scope with purpose metadata.
     */
    public function agencies(array $scope): array
    {
        if ($scope === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($scope), '?'));
        $query = Database::connection()->prepare(
            "SELECT ga.id, i.name, i.code, ga.verification_purpose FROM government_agencies ga
             JOIN institutions i ON i.id=ga.institution_id
             WHERE ga.id IN ({$marks}) AND ga.status='ACTIVE' AND i.status='ACTIVE' ORDER BY i.name"
        );
        $query->execute(array_values(array_map('intval', $scope)));
        return $query->fetchAll();
    }

    /**
     * Default certificate verification entry point (backward-compatible).
     */
    public function verify(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        return $this->verifyCertificate($data, $userId, $agencyScope, $ip, $agent);
    }

    /**
     * Standard certificate verification for authorized government agencies.
     */
    public function verifyCertificate(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) ($data['government_agency_id'] ?? 0);
        $this->assertAgencyScope($agencyId, $agencyScope);

        $number = strtoupper(trim((string) ($data['certificate_number'] ?? '')));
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

        $this->logVerification(
            $pdo,
            $certificate['id'] ?? null,
            'CERTIFICATE',
            $agencyId,
            $userId,
            $data['request_reference'] ?? null,
            $data['purpose'] ?? '',
            $outcome,
            $ip,
            $agent,
            'Agency certificate verification performed.'
        );

        if (!$certificate) {
            return ['outcome' => 'NOT_FOUND'];
        }
        return [
            'outcome' => $outcome,
            'verification_type' => 'CERTIFICATE',
            'certificate_number' => $certificate['certificate_number'],
            'certificate_type' => $certificate['certificate_type'],
            'certificate_status' => $certificate['status'],
            'limited_name' => $certificate['first_name'] . ' ' . mb_substr((string) $certificate['last_name'], 0, 1) . '.',
            'registration_date' => $certificate['registration_date'],
            'issue_date' => $certificate['issue_date'],
        ];
    }

    /**
     * Specialized Immigration Department workflow: Verify parent-child lineage for citizenship & passport eligibility.
     */
    public function verifyImmigrationLineage(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) ($data['government_agency_id'] ?? 0);
        $this->assertAgencyScope($agencyId, $agencyScope);

        $childIdStr = trim((string) ($data['child_identifier'] ?? ''));
        $parentIdStr = trim((string) ($data['parent_identifier'] ?? ''));
        $pdo = Database::connection();

        // Find child citizen
        $childQ = $pdo->prepare(
            'SELECT c.id, c.citizen_number, c.first_name, c.last_name, br.id AS birth_record_id, br.registration_number
             FROM citizens c
             LEFT JOIN birth_records br ON br.child_citizen_id=c.id
             WHERE c.citizen_number=:id1 OR br.registration_number=:id2 LIMIT 1'
        );
        $childQ->execute(['id1' => $childIdStr, 'id2' => $childIdStr]);
        $child = $childQ->fetch();

        // Find parent citizen
        $parentQ = $pdo->prepare(
            'SELECT c.id, c.citizen_number, c.first_name, c.last_name
             FROM citizens c
             WHERE c.citizen_number=:id1 OR (c.first_name=:first AND c.last_name=:last) LIMIT 1'
        );
        $nameParts = preg_split('/\s+/', $parentIdStr, 2);
        $parentQ->execute([
            'id1' => $parentIdStr,
            'first' => $nameParts[0] ?? '',
            'last' => $nameParts[1] ?? '',
        ]);
        $parent = $parentQ->fetch();

        if (!$child || !$parent) {
            $this->logVerification(
                $pdo,
                null,
                'IMMIGRATION_LINEAGE',
                $agencyId,
                $userId,
                $data['request_reference'] ?? null,
                $data['purpose'] ?? '',
                'NOT_FOUND',
                $ip,
                $agent,
                'Immigration lineage verification: citizen not found.'
            );
            return [
                'outcome' => 'NOT_FOUND',
                'verification_type' => 'IMMIGRATION_LINEAGE',
                'relationship_confirmed' => false,
            ];
        }

        $childId = (int) $child['id'];
        $parentId = (int) $parent['id'];

        // Check citizen_relationships
        $relQ = $pdo->prepare(
            'SELECT relationship_type FROM citizen_relationships
             WHERE (citizen_id=:child AND related_citizen_id=:parent AND relationship_type IN ("PARENT","MOTHER","FATHER"))
                OR (citizen_id=:parent2 AND related_citizen_id=:child2 AND relationship_type IN ("CHILD","SON","DAUGHTER"))
             LIMIT 1'
        );
        $relQ->execute(['child' => $childId, 'parent' => $parentId, 'parent2' => $parentId, 'child2' => $childId]);
        $relRow = $relQ->fetch();

        // Also check birth_records
        $birthLinkQ = $pdo->prepare(
            'SELECT id FROM birth_records
             WHERE child_citizen_id=:child AND (mother_citizen_id=:parent1 OR father_citizen_id=:parent2)
             LIMIT 1'
        );
        $birthLinkQ->execute(['child' => $childId, 'parent1' => $parentId, 'parent2' => $parentId]);
        $hasBirthLink = (bool) $birthLinkQ->fetchColumn();

        $isConfirmed = ($relRow !== false || $hasBirthLink);
        $outcome = $isConfirmed ? 'VALID' : 'INVALID';
        $relType = $relRow ? (string) $relRow['relationship_type'] : ($hasBirthLink ? 'PARENT' : null);

        $this->logVerification(
            $pdo,
            null,
            'IMMIGRATION_LINEAGE',
            $agencyId,
            $userId,
            $data['request_reference'] ?? null,
            $data['purpose'] ?? '',
            $outcome,
            $ip,
            $agent,
            'Immigration lineage verification performed.'
        );

        return [
            'outcome' => $outcome,
            'verification_type' => 'IMMIGRATION_LINEAGE',
            'relationship_confirmed' => $isConfirmed,
            'relationship_type' => $relType,
            'child_limited_name' => $child['first_name'] . ' ' . mb_substr((string) $child['last_name'], 0, 1) . '.',
            'parent_limited_name' => $parent['first_name'] . ' ' . mb_substr((string) $parent['last_name'], 0, 1) . '.',
            'citizenship_basis' => $isConfirmed ? 'Sierra Leone Civil Registration by Descent' : 'Lineage unconfirmed in civil register',
            'registration_number' => $child['registration_number'] ?: 'N/A',
        ];
    }

    /**
     * Specialized Immigration Department workflow: Verify birth record and date of birth for travel documents.
     */
    public function verifyImmigrationAge(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) ($data['government_agency_id'] ?? 0);
        $this->assertAgencyScope($agencyId, $agencyScope);

        $regNumber = trim((string) ($data['registration_number'] ?? ''));
        $claimed = trim((string) ($data['claimed_date_of_birth'] ?? ''));
        $pdo = Database::connection();

        $query = $pdo->prepare(
            'SELECT br.registration_number, br.birth_date, br.status, d.name AS district_name,
                    c.first_name, c.last_name
             FROM birth_records br
             JOIN citizens c ON c.id=br.child_citizen_id
             JOIN districts d ON d.id=br.district_id
             WHERE br.registration_number=:num AND br.status IN ("APPROVED", "CERTIFICATE_ISSUED")
             LIMIT 1'
        );
        $query->execute(['num' => $regNumber]);
        $row = $query->fetch();

        if (!$row) {
            $this->logVerification(
                $pdo,
                null,
                'IMMIGRATION_AGE',
                $agencyId,
                $userId,
                $data['request_reference'] ?? null,
                $data['purpose'] ?? '',
                'NOT_FOUND',
                $ip,
                $agent,
                'Immigration age verification: birth record not found.'
            );
            return [
                'outcome' => 'NOT_FOUND',
                'verification_type' => 'IMMIGRATION_AGE',
                'date_of_birth_matches' => false,
            ];
        }

        $dobMatches = ($row['birth_date'] === $claimed);
        $outcome = $dobMatches ? 'VALID' : 'INVALID';

        $this->logVerification(
            $pdo,
            null,
            'IMMIGRATION_AGE',
            $agencyId,
            $userId,
            $data['request_reference'] ?? null,
            $data['purpose'] ?? '',
            $outcome,
            $ip,
            $agent,
            'Immigration birth and age verification performed.'
        );

        return [
            'outcome' => $outcome,
            'verification_type' => 'IMMIGRATION_AGE',
            'date_of_birth_matches' => $dobMatches,
            'limited_name' => $row['first_name'] . ' ' . mb_substr((string) $row['last_name'], 0, 1) . '.',
            'record_status' => $row['status'],
            'district' => $row['district_name'],
            'registration_number' => $row['registration_number'],
        ];
    }

    /**
     * Specialized Sierra Leone Police workflow: Confirm deceased status and date of death for investigations.
     */
    public function verifyPoliceDeceasedStatus(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) ($data['government_agency_id'] ?? 0);
        $this->assertAgencyScope($agencyId, $agencyScope);

        $identifier = trim((string) ($data['identifier'] ?? ''));
        $pdo = Database::connection();

        $query = $pdo->prepare(
            'SELECT c.id, c.first_name, c.last_name, c.status, c.deceased_at, c.citizen_number,
                    dr.registration_number AS death_registration_number, dr.death_date,
                    dc.category AS cause_category
             FROM citizens c
             LEFT JOIN death_records dr ON dr.deceased_citizen_id=c.id AND dr.status IN ("APPROVED","CERTIFICATE_ISSUED")
             LEFT JOIN death_causes dc ON dc.id=dr.death_cause_id
             WHERE c.citizen_number=:id1 OR dr.registration_number=:id2
             LIMIT 1'
        );
        $query->execute(['id1' => $identifier, 'id2' => $identifier]);
        $row = $query->fetch();

        if (!$row) {
            $this->logVerification(
                $pdo,
                null,
                'POLICE_DECEASED',
                $agencyId,
                $userId,
                $data['request_reference'] ?? null,
                $data['purpose'] ?? '',
                'NOT_FOUND',
                $ip,
                $agent,
                'Police deceased-status verification: citizen not found.'
            );
            return [
                'outcome' => 'NOT_FOUND',
                'verification_type' => 'POLICE_DECEASED',
                'is_recorded_deceased' => null,
            ];
        }

        $isDeceased = ($row['status'] === 'DECEASED' || $row['deceased_at'] !== null || !empty($row['death_registration_number']));
        $deathDate = $row['death_date'] ?? ($row['deceased_at'] ? substr((string) $row['deceased_at'], 0, 10) : null);
        $outcome = 'VALID';

        $this->logVerification(
            $pdo,
            null,
            'POLICE_DECEASED',
            $agencyId,
            $userId,
            $data['request_reference'] ?? null,
            $data['purpose'] ?? '',
            $outcome,
            $ip,
            $agent,
            'Police deceased status verification performed.'
        );

        return [
            'outcome' => $outcome,
            'verification_type' => 'POLICE_DECEASED',
            'is_recorded_deceased' => $isDeceased,
            'limited_name' => $row['first_name'] . ' ' . mb_substr((string) $row['last_name'], 0, 1) . '.',
            'death_date' => $isDeceased ? $deathDate : null,
            'cause_category' => $isDeceased ? ($row['cause_category'] ?? 'Not stated') : null,
            'registration_number' => $isDeceased ? ($row['death_registration_number'] ?? 'N/A') : null,
        ];
    }

    /**
     * Specialized Sierra Leone Police workflow: Confirm suspect/victim age and juvenile/adult classification.
     */
    public function verifyPoliceAgeConfirmation(array $data, int $userId, array $agencyScope, string $ip, string $agent): array
    {
        $agencyId = (int) ($data['government_agency_id'] ?? 0);
        $this->assertAgencyScope($agencyId, $agencyScope);

        $identifier = trim((string) ($data['identifier'] ?? ''));
        $claimed = trim((string) ($data['claimed_date_of_birth'] ?? ''));
        $pdo = Database::connection();

        $query = $pdo->prepare(
            'SELECT c.id, c.first_name, c.last_name, c.date_of_birth, br.registration_number, br.birth_date
             FROM citizens c
             LEFT JOIN birth_records br ON br.child_citizen_id=c.id
             WHERE c.citizen_number=:id1 OR br.registration_number=:id2
             LIMIT 1'
        );
        $query->execute(['id1' => $identifier, 'id2' => $identifier]);
        $row = $query->fetch();

        if (!$row) {
            $this->logVerification(
                $pdo,
                null,
                'POLICE_AGE',
                $agencyId,
                $userId,
                $data['request_reference'] ?? null,
                $data['purpose'] ?? '',
                'NOT_FOUND',
                $ip,
                $agent,
                'Police age confirmation: citizen not found.'
            );
            return [
                'outcome' => 'NOT_FOUND',
                'verification_type' => 'POLICE_AGE',
                'date_of_birth_matches' => false,
            ];
        }

        $actualDob = $row['date_of_birth'] ?: $row['birth_date'];
        $dobMatches = ($actualDob === $claimed);
        $outcome = $dobMatches ? 'VALID' : 'INVALID';

        // Calculate age classification
        $ageYears = null;
        $classification = 'UNKNOWN';
        if ($actualDob) {
            $birthDate = new DateTimeImmutable($actualDob);
            $now = new DateTimeImmutable();
            $ageYears = $birthDate->diff($now)->y;
            $classification = $ageYears >= 18 ? 'ADULT (18+)' : 'JUVENILE (UNDER 18)';
        }

        $this->logVerification(
            $pdo,
            null,
            'POLICE_AGE',
            $agencyId,
            $userId,
            $data['request_reference'] ?? null,
            $data['purpose'] ?? '',
            $outcome,
            $ip,
            $agent,
            'Police age confirmation verification performed.'
        );

        return [
            'outcome' => $outcome,
            'verification_type' => 'POLICE_AGE',
            'date_of_birth_matches' => $dobMatches,
            'limited_name' => $row['first_name'] . ' ' . mb_substr((string) $row['last_name'], 0, 1) . '.',
            'age_classification' => $classification,
            'approximate_age_years' => $ageYears,
        ];
    }

    /**
     * Retrieve scoped verification history for the assigned agencies.
     */
    public function history(int $userId, array $agencyScope, bool $allAgencyUsers): array
    {
        if ($agencyScope === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($agencyScope), '?'));
        $sql = "SELECT cv.id, cv.government_agency_id, i.name AS agency_name, u.username,
                cv.verification_type, cv.request_reference, cv.purpose, cv.outcome, cv.verified_at,
                c.certificate_number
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

    /**
     * Enforce agency scope.
     */
    private function assertAgencyScope(int $agencyId, array $agencyScope): void
    {
        if ($agencyId < 1 || !in_array($agencyId, array_map('intval', $agencyScope), true)) {
            throw new \DomainException('The selected agency is outside your assigned scope.');
        }
    }

    /**
     * Atomic logging of verification attempt and audit event with hashed IP and User-Agent.
     */
    private function logVerification(
        PDO $pdo,
        ?int $certificateId,
        string $verificationType,
        int $agencyId,
        int $userId,
        ?string $reference,
        string $purpose,
        string $outcome,
        string $ip,
        string $agent,
        string $summary
    ): void {
        $key = (string) Config::get('security.audit_hash_key', 'local-development-key');
        $pdo->beginTransaction();
        try {
            $log = $pdo->prepare(
                'INSERT INTO certificate_verifications
                 (certificate_id, verification_type, government_agency_id, requested_by_user_id, verification_channel,
                  request_reference, purpose, outcome, requester_ip_hash, user_agent_hash)
                 VALUES(:certificate, :vtype, :agency, :user, "AGENCY_PORTAL", :reference, :purpose, :outcome, :ip, :agent)'
            );
            $log->execute([
                'certificate' => $certificateId,
                'vtype' => $verificationType,
                'agency' => $agencyId,
                'user' => $userId,
                'reference' => trim((string) ($reference ?? '')) ?: null,
                'purpose' => trim($purpose),
                'outcome' => $outcome,
                'ip' => hash_hmac('sha256', $ip, $key),
                'agent' => hash_hmac('sha256', $agent, $key),
            ]);
            $verificationId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO audit_logs(user_id, event_type, entity_type, entity_identifier, action, outcome, summary)
                 VALUES(:user, "AGENCY_VERIFICATION", "certificate_verifications", :id, "verify", :outcome, :summary)'
            )->execute([
                'user' => $userId,
                'id' => (string) $verificationId,
                'outcome' => in_array($outcome, ['VALID', 'SUCCESS'], true) ? 'SUCCESS' : 'FAILURE',
                'summary' => $summary,
            ]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }
}
