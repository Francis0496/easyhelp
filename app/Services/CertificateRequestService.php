<?php
declare(strict_types=1);

namespace EasyHelp\Services;

use EasyHelp\Core\{Config, Database, Session};
use DomainException;
use PDO;
use Throwable;

/** Staff-only request workflow. Public tracking never returns this service's records. */
final class CertificateRequestService
{
    public const TRANSITIONS = [
        'SUBMITTED' => ['UNDER_REVIEW', 'CANCELLED'],
        'UNDER_REVIEW' => ['APPROVED', 'REJECTED', 'CANCELLED'],
        'APPROVED' => ['READY', 'CANCELLED'],
        'READY' => ['COLLECTED', 'CANCELLED'],
    ];

    public function authorize(): int
    {
        if (!AuthService::can('requests.manage') ||
            ((bool) Config::get('security.mfa_required') && !Session::get('mfa_verified', false))) {
            throw new DomainException('You do not have permission to process certificate requests.');
        }
        return (int) AuthService::user()['user_id'];
    }

    public function listing(string $status = '', int $page = 1): array
    {
        $this->authorize();
        $statuses = ['SUBMITTED', 'UNDER_REVIEW', 'APPROVED', 'READY', 'COLLECTED', 'REJECTED', 'CANCELLED'];
        if ($status !== '' && !in_array($status, $statuses, true)) throw new DomainException('Invalid status filter.');
        $pdo = Database::connection();
        $where = $status !== '' ? ' WHERE status=:status' : '';
        $params = $status !== '' ? ['status' => $status] : [];
        $count = $pdo->prepare('SELECT COUNT(*) FROM certificate_requests' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / 25));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * 25;
        $q = $pdo->prepare('SELECT id,request_number,certificate_type,requester_name,subject_name,status,created_at
            FROM certificate_requests' . $where . ' ORDER BY created_at DESC,id DESC LIMIT 25 OFFSET ' . $offset);
        $q->execute($params);
        return ['requests' => $q->fetchAll(), 'status' => $status, 'statuses' => $statuses, 'page' => $page, 'pages' => $pages, 'total' => $total];
    }

    public function details(int $id): array
    {
        $this->authorize();
        $q = Database::connection()->prepare('SELECT r.*,c.certificate_number,c.status certificate_status,
            COALESCE(b.registration_number,d.registration_number) linked_registration
            FROM certificate_requests r LEFT JOIN certificates c ON c.id=r.certificate_id
            LEFT JOIN birth_records b ON b.id=r.birth_record_id LEFT JOIN death_records d ON d.id=r.death_record_id
            WHERE r.id=:id');
        $q->execute(['id' => $id]);
        $row = $q->fetch();
        if (!$row) throw new DomainException('Request not found.');
        // The hash is not needed even by the staff interface.
        unset($row['tracking_token_hash']);
        $history = Database::connection()->prepare("SELECT a.event_type,a.summary,a.occurred_at,u.username
            FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id
            WHERE a.entity_type='certificate_requests' AND (a.entity_identifier=:id OR a.entity_identifier=:number) ORDER BY a.id");
        $history->execute(['id' => (string) $id, 'number' => $row['request_number']]);
        return ['request' => $row, 'history' => $history->fetchAll(), 'actions' => self::TRANSITIONS[$row['status']] ?? []];
    }

    /** Locks the request; an expected status makes stale forms and duplicate actions fail safely. */
    public function transition(int $id, array $data): void
    {
        $actor = $this->authorize();
        foreach (['status', 'expected_status', 'notes', 'registration_number', 'identity_checked'] as $key) {
            if (isset($data[$key]) && !is_string($data[$key])) throw new DomainException('Invalid request fields.');
        }
        $next = $data['status'] ?? '';
        $notes = trim($data['notes'] ?? '');
        if (mb_strlen($notes) < 5 || mb_strlen($notes) > 1000) {
            throw new DomainException('Enter an internal reason between 5 and 1,000 characters.');
        }
        if (in_array($next, ['APPROVED', 'COLLECTED'], true) && ($data['identity_checked'] ?? '') !== '1') {
            throw new DomainException('Confirm that identity and entitlement have been checked.');
        }
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM certificate_requests WHERE id=:id FOR UPDATE');
            $q->execute(['id' => $id]);
            $row = $q->fetch();
            if (!$row) throw new DomainException('Request not found.');
            $before = $row['status'];
            if (($data['expected_status'] ?? '') !== $before) throw new DomainException('This request changed. Reload it before continuing.');
            if (!in_array($next, self::TRANSITIONS[$before] ?? [], true)) throw new DomainException('That status change is not allowed.');

            $birth = $row['certificate_type'] === 'BIRTH';
            $table = $birth ? 'birth_records' : 'death_records';
            $column = $birth ? 'birth_record_id' : 'death_record_id';
            $recordId = $row[$column];
            $certificateId = $row['certificate_id'];
            if ($next === 'APPROVED') {
                if (!AuthService::can($birth ? 'births.approve' : 'deaths.approve')) {
                    throw new DomainException('Registration approval permission is required for this certificate type.');
                }
                $number = trim($data['registration_number'] ?? '');
                if ($number === '' || mb_strlen($number) > 40) throw new DomainException('Enter the verified registration number.');
                $record = $pdo->prepare("SELECT id,status FROM {$table} WHERE registration_number=:number FOR UPDATE");
                $record->execute(['number' => $number]);
                $matched = $record->fetch();
                if (!$matched || !in_array($matched['status'], ['APPROVED', 'CERTIFICATE_ISSUED'], true)) {
                    throw new DomainException('An approved registration of the matching certificate type is required.');
                }
                $recordId = (int) $matched['id'];
            }
            if (in_array($next, ['READY', 'COLLECTED'], true)) {
                $record = $pdo->prepare("SELECT status FROM {$table} WHERE id=:id FOR UPDATE");
                $record->execute(['id' => $recordId]);
                if (!in_array($record->fetchColumn(), ['APPROVED', 'CERTIFICATE_ISSUED'], true)) {
                    throw new DomainException('The linked registration is no longer eligible.');
                }
                $sql = "SELECT id FROM certificates WHERE {$column}=:record AND certificate_type=:type AND status='ACTIVE'";
                $params = ['record' => $recordId, 'type' => $row['certificate_type']];
                if ($next === 'COLLECTED') { $sql .= ' AND id=:certificate'; $params['certificate'] = $certificateId; }
                $certificate = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 1 FOR UPDATE');
                $certificate->execute($params);
                $certificateId = $certificate->fetchColumn();
                if (!$certificateId) throw new DomainException('An active matching certificate is required. Issue it first; cancel and review a new request if a ready certificate was revoked or replaced.');
            }
            $update = $pdo->prepare("UPDATE certificate_requests SET status=:status,{$column}=:record,
                certificate_id=:certificate,reviewed_by=:actor,reviewed_at=NOW(),decision_notes=:notes,
                fulfilled_at=IF(:ready='READY',NOW(),fulfilled_at),collected_at=IF(:collected='COLLECTED',NOW(),collected_at)
                WHERE id=:id");
            $update->execute(['status' => $next, 'record' => $recordId, 'certificate' => $certificateId ?: null,
                'actor' => $actor, 'notes' => $notes, 'ready' => $next, 'collected' => $next, 'id' => $id]);
            $pdo->prepare("INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary,before_data,after_data)
                VALUES(:actor,'CERTIFICATE_REQUEST_UPDATED','certificate_requests',:id,'workflow','SUCCESS',:summary,:old,:new)")
                ->execute(['actor' => $actor, 'id' => (string) $id, 'summary' => "{$before} → {$next}",
                    'old' => json_encode(['status' => $before]), 'new' => json_encode(['status' => $next,
                        'record_id' => $recordId, 'certificate_id' => $certificateId ?: null,
                        'identity_checked' => in_array($next, ['APPROVED', 'COLLECTED'], true), 'notes' => $notes])]);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
