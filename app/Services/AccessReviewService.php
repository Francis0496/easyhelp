<?php

declare(strict_types=1);

namespace EasyHelp\Services;

use DomainException;
use EasyHelp\Core\Database;
use PDO;
use Throwable;

/**
 * Periodic access-review campaigns.
 *
 * Central administrators create campaigns assigning reviewers to evaluate
 * each staff member's current access. Reviewers record decisions.
 */
final class AccessReviewService
{
    /**
     * Lists access reviews. Assigned reviewers see their own; central staff see all.
     */
    public function listing(string $decision = '', int $page = 1): array
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');
        $actorId = (int) $user['user_id'];

        $isCentral = AuthService::can('users.view');
        $decisions = ['PENDING', 'CONFIRMED', 'REVOKE_REQUESTED', 'MODIFY_REQUESTED'];
        if ($decision !== '' && !in_array($decision, $decisions, true)) {
            throw new DomainException('Invalid decision filter.');
        }

        $pdo = Database::connection();
        $where = [];
        $params = [];

        if (!$isCentral) {
            $where[] = 'ar.reviewer_id=:reviewer';
            $params['reviewer'] = $actorId;
        }
        if ($decision !== '') {
            $where[] = 'ar.decision=:decision';
            $params['decision'] = $decision;
        }

        $whereClause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = $pdo->prepare('SELECT COUNT(*) FROM access_reviews ar' . $whereClause);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 25));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * 25;

        $q = $pdo->prepare("SELECT ar.id,ar.campaign_name,ar.decision,ar.due_date,ar.decided_at,ar.created_at,
            subject.first_name subject_first,subject.last_name subject_last,subject.username subject_username,
            i.name institution_name,
            reviewer.first_name reviewer_first,reviewer.last_name reviewer_last
            FROM access_reviews ar
            JOIN users subject ON subject.id=ar.user_id
            JOIN institutions i ON i.id=ar.institution_id
            JOIN users reviewer ON reviewer.id=ar.reviewer_id
            {$whereClause} ORDER BY ar.due_date ASC,ar.id DESC LIMIT 25 OFFSET {$offset}");
        $q->execute($params);

        return [
            'reviews' => $q->fetchAll(),
            'decision' => $decision,
            'decisions' => $decisions,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'is_central' => $isCentral,
        ];
    }

    /**
     * Creates an access-review campaign for an institution's active employees.
     */
    public function createCampaign(array $data): int
    {
        if (!AuthService::can('users.view') || !AuthService::can('institutions.manage')) {
            throw new DomainException('users.view and institutions.manage permissions are required to create review campaigns.');
        }
        $user = AuthService::user();
        $actorId = (int) $user['user_id'];

        $campaignName = trim($data['campaign_name'] ?? '');
        if (mb_strlen($campaignName) < 5 || mb_strlen($campaignName) > 200) {
            throw new DomainException('Campaign name must be between 5 and 200 characters.');
        }

        $institutionId = (int) ($data['institution_id'] ?? 0);
        if ($institutionId < 1) throw new DomainException('Institution is required.');

        $reviewerId = (int) ($data['reviewer_id'] ?? 0);
        if ($reviewerId < 1) throw new DomainException('Reviewer is required.');

        $dueDate = $data['due_date'] ?? '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) || $dueDate < date('Y-m-d')) {
            throw new DomainException('Due date must be a valid future date.');
        }

        $pdo = Database::connection();

        // Verify reviewer is active
        $check = $pdo->prepare('SELECT status FROM users WHERE id=:id AND deleted_at IS NULL');
        $check->execute(['id' => $reviewerId]);
        if ($check->fetchColumn() !== 'ACTIVE') {
            throw new DomainException('Reviewer must be an active user.');
        }

        // Get active employees for the institution
        $employees = $pdo->prepare('SELECT e.user_id,
            GROUP_CONCAT(DISTINCT r.display_name ORDER BY r.display_name SEPARATOR \', \') `current_role`,
            GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR \', \') current_permissions
            FROM user_employment_profiles e
            JOIN users u ON u.id=e.user_id AND u.deleted_at IS NULL AND u.status=\'ACTIVE\'
            LEFT JOIN user_roles ur ON ur.user_id=e.user_id
            LEFT JOIN roles r ON r.id=ur.role_id
            LEFT JOIN role_permissions rp ON rp.role_id=ur.role_id
            LEFT JOIN permissions p ON p.id=rp.permission_id
            WHERE e.institution_id=:inst AND e.employment_status=\'ACTIVE\'
            GROUP BY e.user_id');
        $employees->execute(['inst' => $institutionId]);
        $rows = $employees->fetchAll();

        if (empty($rows)) {
            throw new DomainException('No active employees found for this institution.');
        }

        $pdo->beginTransaction();
        try {
            $insert = $pdo->prepare('INSERT INTO access_reviews
                (campaign_name,user_id,institution_id,reviewer_id,`current_role`,current_permissions,due_date,created_by)
                VALUES(:campaign,:user,:institution,:reviewer,:role,:permissions,:due,:actor)');

            $created = 0;
            foreach ($rows as $emp) {
                try {
                    $insert->execute([
                        'campaign' => $campaignName,
                        'user' => $emp['user_id'],
                        'institution' => $institutionId,
                        'reviewer' => $reviewerId,
                        'role' => $emp['current_role'],
                        'permissions' => $emp['current_permissions'],
                        'due' => $dueDate,
                        'actor' => $actorId,
                    ]);
                    $created++;
                } catch (\PDOException $e) {
                    // Skip duplicates (unique constraint on campaign_name + user_id)
                    if (str_contains($e->getMessage(), 'Duplicate entry')) continue;
                    throw $e;
                }
            }

            if ($created === 0) {
                throw new DomainException('All employees already have reviews in this campaign.');
            }

            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                VALUES(:actor,\'ACCESS_REVIEW_CAMPAIGN_CREATED\',\'access_reviews\',:inst,\'create\',\'SUCCESS\',:summary)')
                ->execute([
                    'actor' => $actorId,
                    'inst' => (string) $institutionId,
                    'summary' => "Access review campaign \"{$campaignName}\" created with {$created} reviews.",
                ]);

            // Notify the reviewer
            (new NotificationService())->send(
                $reviewerId,
                'ACCESS_REVIEW',
                'Access review assigned',
                "You have been assigned {$created} access reviews in campaign \"{$campaignName}\" due by {$dueDate}.",
                '/admin/iam/reviews'
            );

            $pdo->commit();
            return $created;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Returns details of a single access review.
     */
    public function details(int $id): array
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');
        $actorId = (int) $user['user_id'];

        $pdo = Database::connection();
        $q = $pdo->prepare("SELECT ar.*,
            subject.first_name subject_first,subject.last_name subject_last,subject.username subject_username,
            i.name institution_name,
            reviewer.first_name reviewer_first,reviewer.last_name reviewer_last,reviewer.username reviewer_username,
            creator.first_name creator_first,creator.last_name creator_last
            FROM access_reviews ar
            JOIN users subject ON subject.id=ar.user_id
            JOIN institutions i ON i.id=ar.institution_id
            JOIN users reviewer ON reviewer.id=ar.reviewer_id
            JOIN users creator ON creator.id=ar.created_by
            WHERE ar.id=:id");
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        if (!$row) throw new DomainException('Access review not found.');

        $isCentral = AuthService::can('users.view');
        $isReviewer = (int) $row['reviewer_id'] === $actorId;
        if (!$isCentral && !$isReviewer) {
            throw new DomainException('You do not have permission to view this review.');
        }

        return [
            'review' => $row,
            'can_decide' => $isReviewer && $row['decision'] === 'PENDING',
            'is_central' => $isCentral,
        ];
    }

    /**
     * Records a reviewer's decision on an access review.
     */
    public function recordDecision(int $id, string $decision, string $notes): void
    {
        $user = AuthService::user();
        if (!$user) throw new DomainException('Authentication required.');
        $actorId = (int) $user['user_id'];

        $validDecisions = ['CONFIRMED', 'REVOKE_REQUESTED', 'MODIFY_REQUESTED'];
        if (!in_array($decision, $validDecisions, true)) {
            throw new DomainException('Invalid decision.');
        }
        $notes = trim($notes);
        if (mb_strlen($notes) < 5 || mb_strlen($notes) > 1000) {
            throw new DomainException('Decision notes must be between 5 and 1,000 characters.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM access_reviews WHERE id=:id FOR UPDATE');
            $q->execute(['id' => $id]);
            $row = $q->fetch();
            if (!$row) throw new DomainException('Access review not found.');
            if ((int) $row['reviewer_id'] !== $actorId) {
                throw new DomainException('Only the assigned reviewer can record a decision.');
            }
            if ($row['decision'] !== 'PENDING') {
                throw new DomainException('A decision has already been recorded for this review.');
            }

            $pdo->prepare('UPDATE access_reviews SET decision=:decision,decision_notes=:notes,decided_at=NOW() WHERE id=:id')
                ->execute(['decision' => $decision, 'notes' => $notes, 'id' => $id]);

            $pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary)
                VALUES(:actor,\'ACCESS_REVIEW_DECIDED\',\'access_reviews\',:id,\'update\',\'SUCCESS\',:summary)')
                ->execute([
                    'actor' => $actorId,
                    'id' => (string) $id,
                    'summary' => "Access review for user #{$row['user_id']} decided: {$decision}.",
                ]);

            // Notify central administrators if action is needed
            if ($decision !== 'CONFIRMED') {
                (new NotificationService())->sendToPermission(
                    'users.suspend',
                    'ACCESS_REVIEW',
                    'Access review requires action',
                    "An access review for user #{$row['user_id']} resulted in: {$decision}.",
                    '/admin/iam/reviews/' . $id
                );
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
