<?php

declare(strict_types=1);

namespace EasyHelp\Services;

use DomainException;
use EasyHelp\Core\{Config, Database, Session};
use PDO;
use Throwable;

/**
 * Departmental IAM account-change requests.
 *
 * Organization administrators submit requests; central NCRA staff approve or reject.
 * Approved requests execute the account change transactionally using existing services.
 */
final class IamRequestService
{
    private const REQUEST_TYPES = ['CREATE', 'MODIFY', 'SUSPEND', 'REACTIVATE', 'TERMINATE'];

    public static function canAccessGovernance(int $userId): bool
    {
        try {
            $perms = (new PermissionService())->forUser($userId);
            if (in_array('users.view', $perms, true)) {
                return true;
            }
            $pdo = Database::connection();
            $q = $pdo->prepare("SELECT (
                SELECT COUNT(*) FROM organization_administrators oa
                JOIN user_employment_profiles e ON e.user_id=oa.user_id AND e.institution_id=oa.institution_id
                WHERE oa.user_id=:user1 AND oa.revoked_at IS NULL AND e.employment_status='ACTIVE'
            ) + (
                SELECT COUNT(*) FROM access_reviews WHERE reviewer_id=:user2
            )");
            $q->execute(['user1' => $userId, 'user2' => $userId]);
            return ((int) $q->fetchColumn()) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Returns the actor's user_id if the current user is an active organization administrator.
     * Optionally checks institution scope.
     */
    public function authorizeOrgAdmin(?int $institutionId = null): int
    {
        $user = AuthService::user();
        if (!$user) {
            throw new DomainException('Authentication required.');
        }
        $actorId = (int) $user['user_id'];
        $pdo = Database::connection();

        $sql = 'SELECT oa.institution_id FROM organization_administrators oa
            JOIN user_employment_profiles e ON e.user_id=oa.user_id AND e.institution_id=oa.institution_id
            WHERE oa.user_id=:user AND oa.revoked_at IS NULL AND e.employment_status=\'ACTIVE\'';
        $params = ['user' => $actorId];

        if ($institutionId !== null) {
            $sql .= ' AND oa.institution_id=:institution';
            $params['institution'] = $institutionId;
        }

        $q = $pdo->prepare($sql);
        $q->execute($params);
        $institutions = $q->fetchAll(PDO::FETCH_COLUMN);

        if (empty($institutions)) {
            throw new DomainException('You must be an active organization administrator to perform this action.');
        }

        return $actorId;
    }

    /**
     * Returns the actor's user_id if they can review requests centrally.
     */
    public function authorizeCentralReviewer(): int
    {
        if (!AuthService::can('users.create') && !AuthService::can('users.suspend')) {
            throw new DomainException('Central staff permission is required to review IAM requests.');
        }
        if ((bool) Config::get('security.mfa_required') && !Session::get('mfa_verified', false)) {
            throw new DomainException('MFA verification is required.');
        }
        return (int) AuthService::user()['user_id'];
    }

    /**
     * Lists requests. Org admins see their institution only; central staff see all.
     */
    public function listing(string $status = '', int $page = 1): array
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');

        $isCentral = AuthService::can('users.view');
        $orgInstitutions = [];
        if (!$isCentral) {
            try {
                $this->authorizeOrgAdmin();
                $pdo = Database::connection();
                $q = $pdo->prepare('SELECT oa.institution_id FROM organization_administrators oa
                    JOIN user_employment_profiles e ON e.user_id=oa.user_id AND e.institution_id=oa.institution_id
                    WHERE oa.user_id=:user AND oa.revoked_at IS NULL AND e.employment_status=\'ACTIVE\'');
                $q->execute(['user' => (int) $user['user_id']]);
                $orgInstitutions = $q->fetchAll(PDO::FETCH_COLUMN);
            } catch (DomainException) {
                throw new DomainException('You do not have permission to view IAM requests.');
            }
        }

        $statuses = ['PENDING', 'APPROVED', 'REJECTED', 'CANCELLED'];
        if ($status !== '' && !in_array($status, $statuses, true)) {
            throw new DomainException('Invalid status filter.');
        }

        $pdo = Database::connection();
        $where = [];
        $params = [];

        if ($status !== '') {
            $where[] = 'r.status=:status';
            $params['status'] = $status;
        }
        if (!$isCentral && $orgInstitutions) {
            $placeholders = [];
            foreach ($orgInstitutions as $i => $instId) {
                $key = "inst{$i}";
                $placeholders[] = ":{$key}";
                $params[$key] = $instId;
            }
            $where[] = 'r.institution_id IN (' . implode(',', $placeholders) . ')';
        }

        $whereClause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $pdo->prepare('SELECT COUNT(*) FROM iam_requests r' . $whereClause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 25));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * 25;

        $q = $pdo->prepare("SELECT r.id,r.request_type,r.status,r.justification,r.created_at,r.reviewed_at,
            i.name institution_name,
            requester.first_name requester_first,requester.last_name requester_last,requester.username requester_username,
            target.first_name target_first,target.last_name target_last,target.username target_username
            FROM iam_requests r
            JOIN institutions i ON i.id=r.institution_id
            JOIN users requester ON requester.id=r.requested_by
            LEFT JOIN users target ON target.id=r.target_user_id
            {$whereClause} ORDER BY r.created_at DESC,r.id DESC LIMIT 25 OFFSET {$offset}");
        $q->execute($params);

        return [
            'requests' => $q->fetchAll(),
            'status' => $status,
            'statuses' => $statuses,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'is_central' => $isCentral,
        ];
    }

    /**
     * Retrieves full details of a single request.
     */
    public function details(int $id): array
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');

        $pdo = Database::connection();
        $q = $pdo->prepare("SELECT r.*,i.name institution_name,
            requester.first_name requester_first,requester.last_name requester_last,requester.username requester_username,
            target.first_name target_first,target.last_name target_last,target.username target_username,
            reviewer.first_name reviewer_first,reviewer.last_name reviewer_last,reviewer.username reviewer_username
            FROM iam_requests r
            JOIN institutions i ON i.id=r.institution_id
            JOIN users requester ON requester.id=r.requested_by
            LEFT JOIN users target ON target.id=r.target_user_id
            LEFT JOIN users reviewer ON reviewer.id=r.reviewed_by
            WHERE r.id=:id");
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        if (!$row) throw new DomainException('Request not found.');

        // Authorization: org admin for this institution OR central staff
        $isCentral = AuthService::can('users.view');
        if (!$isCentral) {
            $this->authorizeOrgAdmin((int) $row['institution_id']);
        }

        $history = $pdo->prepare("SELECT a.event_type,a.summary,a.occurred_at,u.username
            FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
            WHERE a.entity_type='iam_requests' AND a.entity_identifier=:id ORDER BY a.id");
        $history->execute(['id' => (string) $id]);

        $canReview = $isCentral && $row['status'] === 'PENDING';
        $canCancel = !$isCentral && $row['status'] === 'PENDING'
            && (int) $row['requested_by'] === (int) $user['user_id'];

        return [
            'request' => $row,
            'history' => $history->fetchAll(),
            'can_review' => $canReview,
            'can_cancel' => $canCancel,
            'is_central' => $isCentral,
        ];
    }

    /**
     * Creates a new IAM request (org admin only).
     */
    public function submit(array $data): int
    {
        $institutionId = (int) ($data['institution_id'] ?? 0);
        if ($institutionId < 1) throw new DomainException('Institution is required.');

        $actorId = $this->authorizeOrgAdmin($institutionId);

        $type = $data['request_type'] ?? '';
        if (!in_array($type, self::REQUEST_TYPES, true)) {
            throw new DomainException('Invalid request type.');
        }

        $justification = trim($data['justification'] ?? '');
        if (mb_strlen($justification) < 10 || mb_strlen($justification) > 1000) {
            throw new DomainException('Justification must be between 10 and 1,000 characters.');
        }

        // For non-CREATE, target_user_id is required and must belong to the institution
        $targetUserId = (int) ($data['target_user_id'] ?? 0);
        if ($type !== 'CREATE') {
            if ($targetUserId < 1) throw new DomainException('Target user is required for this request type.');
            $pdo = Database::connection();
            $check = $pdo->prepare('SELECT COUNT(*) FROM user_employment_profiles WHERE user_id=:user AND institution_id=:inst');
            $check->execute(['user' => $targetUserId, 'inst' => $institutionId]);
            if ((int) $check->fetchColumn() === 0) {
                throw new DomainException('The target user does not belong to your institution.');
            }
        } else {
            $targetUserId = 0;
        }

        // Build request data JSON (sanitized subset of form data)
        $requestData = $this->buildRequestData($type, $data);

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('INSERT INTO iam_requests
                (request_type,institution_id,target_user_id,requested_by,request_data,justification,status)
                VALUES(:type,:institution,:target,:actor,:data,:justification,\'PENDING\')');
            $q->execute([
                'type' => $type,
                'institution' => $institutionId,
                'target' => $targetUserId ?: null,
                'actor' => $actorId,
                'data' => json_encode($requestData, JSON_UNESCAPED_UNICODE),
                'justification' => $justification,
            ]);
            $id = (int) $pdo->lastInsertId();

            $this->audit($pdo, $actorId, 'IAM_REQUEST_CREATED', $id,
                "IAM {$type} request submitted for institution #{$institutionId}.");

            // Notify central staff
            (new NotificationService())->sendToPermission(
                'users.create',
                'IAM_REQUEST',
                'New IAM request',
                "A departmental administrator submitted a {$type} request requiring review.",
                '/admin/iam/requests/' . $id
            );

            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cancels a PENDING request (org admin who submitted it).
     */
    public function cancel(int $id, string $csrfExpectedStatus): void
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');
        $actorId = (int) $user['user_id'];

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM iam_requests WHERE id=:id FOR UPDATE');
            $q->execute(['id' => $id]);
            $row = $q->fetch();
            if (!$row) throw new DomainException('Request not found.');
            if ($row['status'] !== 'PENDING') throw new DomainException('Only pending requests can be cancelled.');
            if ($csrfExpectedStatus !== 'PENDING') throw new DomainException('This request changed. Reload before continuing.');
            if ((int) $row['requested_by'] !== $actorId) {
                throw new DomainException('You can only cancel your own requests.');
            }

            $pdo->prepare('UPDATE iam_requests SET status=\'CANCELLED\',reviewed_at=NOW() WHERE id=:id')
                ->execute(['id' => $id]);
            $this->audit($pdo, $actorId, 'IAM_REQUEST_CANCELLED', $id, 'IAM request cancelled by requester.');
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Approves or rejects a PENDING request (central staff).
     */
    public function decide(int $id, string $decision, string $notes, string $expectedStatus): void
    {
        $actorId = $this->authorizeCentralReviewer();
        if (!in_array($decision, ['APPROVED', 'REJECTED'], true)) {
            throw new DomainException('Decision must be APPROVED or REJECTED.');
        }
        $notes = trim($notes);
        if (mb_strlen($notes) < 5 || mb_strlen($notes) > 1000) {
            throw new DomainException('Review notes must be between 5 and 1,000 characters.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM iam_requests WHERE id=:id FOR UPDATE');
            $q->execute(['id' => $id]);
            $row = $q->fetch();
            if (!$row) throw new DomainException('Request not found.');
            if ($row['status'] !== 'PENDING') throw new DomainException('Only pending requests can be reviewed.');
            if ($expectedStatus !== 'PENDING') throw new DomainException('This request changed. Reload before continuing.');

            // Additional permission check based on request type
            if ($decision === 'APPROVED') {
                if (in_array($row['request_type'], ['CREATE', 'MODIFY', 'REACTIVATE'], true)) {
                    if (!AuthService::can('users.create')) {
                        throw new DomainException('users.create permission is required to approve account creation/modification requests.');
                    }
                }
                if (in_array($row['request_type'], ['SUSPEND', 'TERMINATE'], true)) {
                    if (!AuthService::can('users.suspend')) {
                        throw new DomainException('users.suspend permission is required to approve suspension/termination requests.');
                    }
                }
            }

            $pdo->prepare('UPDATE iam_requests SET status=:decision,reviewed_by=:actor,review_notes=:notes,reviewed_at=NOW() WHERE id=:id')
                ->execute(['decision' => $decision, 'actor' => $actorId, 'notes' => $notes, 'id' => $id]);

            $this->audit($pdo, $actorId, 'IAM_REQUEST_' . $decision, $id,
                "IAM {$row['request_type']} request {$decision}.");

            // If approved, execute the account change
            if ($decision === 'APPROVED') {
                $this->executeApprovedRequest($pdo, $row, $actorId);
                $pdo->prepare('UPDATE iam_requests SET executed_at=NOW() WHERE id=:id')
                    ->execute(['id' => $id]);
            }

            // Notify the requester
            $statusLabel = $decision === 'APPROVED' ? 'approved and executed' : 'rejected';
            (new NotificationService())->send(
                (int) $row['requested_by'],
                'IAM_REQUEST',
                "IAM request {$statusLabel}",
                "Your {$row['request_type']} request has been {$statusLabel}.",
                '/admin/iam/requests/' . $id
            );

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Executes an approved request within the caller's active database transaction.
     */
    private function executeApprovedRequest(\PDO $pdo, array $request, int $actorId): void
    {
        $data = json_decode($request['request_data'], true);
        if (!is_array($data)) throw new DomainException('Invalid request data.');

        $type = $request['request_type'];
        $institutionId = (int) $request['institution_id'];

        switch ($type) {
            case 'CREATE':
                $password = $data['temporary_password'] ?? bin2hex(random_bytes(8));
                $q = $pdo->prepare('INSERT INTO users(institution_id,username,email,password_hash,first_name,last_name,phone,status,password_changed_at)
                    VALUES(:institution,:username,:email,:password,:first,:last,:phone,\'ACTIVE\',NOW())');
                $q->execute([
                    'institution' => $institutionId,
                    'username' => trim($data['username']),
                    'email' => strtolower(trim($data['email'])),
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'first' => trim($data['first_name']),
                    'last' => trim($data['last_name']),
                    'phone' => trim($data['phone'] ?? '') ?: null,
                ]);
                $userId = (int) $pdo->lastInsertId();

                if (!empty($data['role_id'])) {
                    $pdo->prepare('INSERT INTO user_roles(user_id,role_id,assigned_by) VALUES(:user,:role,:actor)')
                        ->execute(['user' => $userId, 'role' => (int) $data['role_id'], 'actor' => $actorId]);
                }

                if (!empty($data['employee_number'])) {
                    $pdo->prepare('INSERT INTO user_employment_profiles
                        (user_id,institution_id,department_id,position_id,supervisor_user_id,employee_number,employment_status,employment_started_on,created_by)
                        VALUES(:user,:institution,:department,:position,:supervisor,:employee,\'ACTIVE\',:started,:actor)')
                        ->execute([
                            'user' => $userId,
                            'institution' => $institutionId,
                            'department' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
                            'position' => !empty($data['position_id']) ? (int) $data['position_id'] : null,
                            'supervisor' => !empty($data['supervisor_user_id']) ? (int) $data['supervisor_user_id'] : null,
                            'employee' => trim($data['employee_number']),
                            'started' => !empty($data['employment_started_on']) ? $data['employment_started_on'] : date('Y-m-d'),
                            'actor' => $actorId,
                        ]);
                }

                $pdo->prepare('UPDATE iam_requests SET target_user_id=:uid WHERE id=:id')
                    ->execute(['uid' => $userId, 'id' => $request['id']]);

                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                    VALUES(:actor,\'USER_CREATED\',\'users\',:uid,\'create\',\'SUCCESS\',\'Created user via approved IAM request.\')')
                    ->execute(['actor' => $actorId, 'uid' => (string) $userId]);
                break;

            case 'MODIFY':
                $targetId = (int) $request['target_user_id'];
                if ($targetId < 1) throw new DomainException('Target user not set.');

                $status = $data['employment_status'] ?? 'ACTIVE';
                $pdo->prepare('INSERT INTO user_employment_profiles
                    (user_id,institution_id,department_id,position_id,supervisor_user_id,employee_number,employment_status,employment_started_on,employment_ended_on,created_by)
                    VALUES(:user,:institution,:department,:position,:supervisor,:employee,:status,:started,:ended,:actor)
                    ON DUPLICATE KEY UPDATE institution_id=VALUES(institution_id),department_id=VALUES(department_id),position_id=VALUES(position_id),
                    supervisor_user_id=VALUES(supervisor_user_id),employee_number=VALUES(employee_number),employment_status=VALUES(employment_status),
                    employment_started_on=VALUES(employment_started_on),employment_ended_on=VALUES(employment_ended_on),updated_at=CURRENT_TIMESTAMP')
                    ->execute([
                        'user' => $targetId,
                        'institution' => $institutionId,
                        'department' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
                        'position' => !empty($data['position_id']) ? (int) $data['position_id'] : null,
                        'supervisor' => !empty($data['supervisor_user_id']) ? (int) $data['supervisor_user_id'] : null,
                        'employee' => trim($data['employee_number'] ?? ''),
                        'status' => $status,
                        'started' => !empty($data['employment_started_on']) ? $data['employment_started_on'] : null,
                        'ended' => !empty($data['employment_ended_on']) ? $data['employment_ended_on'] : null,
                        'actor' => $actorId,
                    ]);

                $accountStatus = match ($status) {
                    'ACTIVE' => 'ACTIVE',
                    'SUSPENDED', 'ON_LEAVE' => 'SUSPENDED',
                    'TERMINATED' => 'DISABLED',
                    default => 'ACTIVE',
                };
                $pdo->prepare('UPDATE users SET institution_id=:institution,status=:status WHERE id=:user AND deleted_at IS NULL')
                    ->execute(['institution' => $institutionId, 'status' => $accountStatus, 'user' => $targetId]);

                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                    VALUES(:actor,\'IAM_EMPLOYMENT_UPDATED\',\'users\',:uid,\'update\',\'SUCCESS\',\'Employment profile updated via approved IAM request.\')')
                    ->execute(['actor' => $actorId, 'uid' => (string) $targetId]);
                break;

            case 'SUSPEND':
                $targetId = (int) $request['target_user_id'];
                if ($targetId < 1) throw new DomainException('Target user not set.');
                $pdo->prepare('UPDATE users SET status=\'SUSPENDED\',failed_login_count=0,locked_until=NULL WHERE id=:id AND deleted_at IS NULL')
                    ->execute(['id' => $targetId]);
                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                    VALUES(:actor,\'USER_STATUS_CHANGED\',\'users\',:uid,\'update\',\'SUCCESS\',\'Account suspended via approved IAM request.\')')
                    ->execute(['actor' => $actorId, 'uid' => (string) $targetId]);
                break;

            case 'REACTIVATE':
                $targetId = (int) $request['target_user_id'];
                if ($targetId < 1) throw new DomainException('Target user not set.');
                $pdo->prepare('UPDATE users SET status=\'ACTIVE\',failed_login_count=0,locked_until=NULL WHERE id=:id AND deleted_at IS NULL')
                    ->execute(['id' => $targetId]);
                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                    VALUES(:actor,\'USER_STATUS_CHANGED\',\'users\',:uid,\'update\',\'SUCCESS\',\'Account reactivated via approved IAM request.\')')
                    ->execute(['actor' => $actorId, 'uid' => (string) $targetId]);
                break;

            case 'TERMINATE':
                $targetId = (int) $request['target_user_id'];
                if ($targetId < 1) throw new DomainException('Target user not set.');
                $pdo->prepare('UPDATE user_employment_profiles SET employment_status=\'TERMINATED\',employment_ended_on=CURRENT_DATE WHERE user_id=:id')
                    ->execute(['id' => $targetId]);
                $pdo->prepare('UPDATE users SET status=\'DISABLED\' WHERE id=:id AND deleted_at IS NULL')
                    ->execute(['id' => $targetId]);
                $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                    VALUES(:actor,\'USER_STATUS_CHANGED\',\'users\',:uid,\'update\',\'SUCCESS\',\'Employment terminated via approved IAM request.\')')
                    ->execute(['actor' => $actorId, 'uid' => (string) $targetId]);
                break;
        }
    }

    /**
     * Builds a sanitized request data array from form submission.
     */
    private function buildRequestData(string $type, array $data): array
    {
        $safe = [];
        $stringFields = ['first_name', 'last_name', 'username', 'email', 'phone',
            'employee_number', 'employment_status', 'employment_started_on', 'employment_ended_on',
            'temporary_password'];
        $intFields = ['role_id', 'department_id', 'position_id', 'supervisor_user_id'];

        foreach ($stringFields as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $value = trim($data[$field]);
                if ($value !== '') $safe[$field] = mb_substr($value, 0, 254);
            }
        }
        foreach ($intFields as $field) {
            if (isset($data[$field]) && ((int) $data[$field]) > 0) {
                $safe[$field] = (int) $data[$field];
            }
        }

        // Validate minimum required fields per type
        if ($type === 'CREATE') {
            foreach (['first_name', 'last_name', 'username', 'email'] as $required) {
                if (empty($safe[$required])) {
                    throw new DomainException(ucfirst(str_replace('_', ' ', $required)) . ' is required for account creation.');
                }
            }
        }

        return $safe;
    }

    private function audit(\PDO $pdo, int $actor, string $event, int $entityId, string $summary): void
    {
        $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
            VALUES(:actor,:event,\'iam_requests\',:id,\'workflow\',\'SUCCESS\',:summary)')
            ->execute(['actor' => $actor, 'event' => $event, 'id' => (string) $entityId, 'summary' => $summary]);
    }
}
