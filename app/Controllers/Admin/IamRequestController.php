<?php

declare(strict_types=1);

namespace EasyHelp\Controllers\Admin;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Database;
use EasyHelp\Core\Request;
use EasyHelp\Core\Response;
use EasyHelp\Core\Session;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;
use EasyHelp\Services\IamRequestService;
use Throwable;

final class IamRequestController
{
    public function index(Request $request): string
    {
        $service = new IamRequestService();
        try {
            $data = $service->listing(
                (string) $request->input('status', ''),
                max(1, (int) $request->input('page', 1))
            );
        } catch (Throwable $e) {
            return View::render('errors/403', ['title' => 'Access denied', 'message' => $e->getMessage()], 'layouts/app');
        }

        return View::render('admin/iam-requests', array_merge($data, [
            'title' => 'IAM Requests',
            'csrf' => Csrf::token(),
            'success' => Session::get('iam_req_success'),
            'errors' => Session::get('iam_req_errors', []),
        ]), 'layouts/app');
    }

    public function create(): string
    {
        $service = new IamRequestService();
        try {
            $service->authorizeOrgAdmin();
        } catch (Throwable $e) {
            return View::render('errors/403', ['title' => 'Access denied', 'message' => $e->getMessage()], 'layouts/app');
        }

        $user = AuthService::user();
        $actorId = (int) $user['user_id'];
        $pdo = Database::connection();

        $institutions = $pdo->prepare("SELECT DISTINCT i.id,i.name FROM organization_administrators oa
            JOIN institutions i ON i.id=oa.institution_id
            JOIN user_employment_profiles e ON e.user_id=oa.user_id AND e.institution_id=oa.institution_id
            WHERE oa.user_id=:user AND oa.revoked_at IS NULL AND e.employment_status='ACTIVE' AND i.status='ACTIVE'
            ORDER BY i.name");
        $institutions->execute(['user' => $actorId]);

        return View::render('admin/iam-request-create', [
            'title' => 'Submit IAM Request',
            'institutions' => $institutions->fetchAll(),
            'roles' => $pdo->query('SELECT id,display_name FROM roles ORDER BY display_name')->fetchAll(),
            'csrf' => Csrf::token(),
            'errors' => Session::get('iam_req_errors', []),
        ], 'layouts/app');
    }

    public function store(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }

        try {
            $service = new IamRequestService();
            $id = $service->submit($_POST);
            Session::put('iam_req_errors', []);
            Session::put('iam_req_success', 'IAM request submitted and sent for review.');
            Response::redirect(Url::to('/admin/iam/requests/' . $id));
        } catch (Throwable $e) {
            Session::put('iam_req_errors', [$e->getMessage()]);
            Response::redirect(Url::to('/admin/iam/requests/create'));
        }
    }

    public function show(string $id): string
    {
        $service = new IamRequestService();
        try {
            $data = $service->details((int) $id);
        } catch (Throwable $e) {
            return View::render('errors/403', ['title' => 'Access denied', 'message' => $e->getMessage()], 'layouts/app');
        }

        return View::render('admin/iam-request', array_merge($data, [
            'title' => 'IAM Request #' . $id,
            'csrf' => Csrf::token(),
            'success' => Session::get('iam_req_success'),
            'errors' => Session::get('iam_req_errors', []),
        ]), 'layouts/app');
    }

    public function update(Request $request, string $id): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }

        $action = (string) $request->input('action');
        $expectedStatus = (string) $request->input('expected_status');

        try {
            $service = new IamRequestService();
            if ($action === 'cancel') {
                $service->cancel((int) $id, $expectedStatus);
                Session::put('iam_req_success', 'Request cancelled.');
            } elseif (in_array($action, ['approve', 'reject'], true)) {
                $decision = $action === 'approve' ? 'APPROVED' : 'REJECTED';
                $notes = (string) $request->input('review_notes', '');
                $service->decide((int) $id, $decision, $notes, $expectedStatus);
                Session::put('iam_req_success', 'Request ' . strtolower($decision) . '.');
            } else {
                throw new \DomainException('Invalid action.');
            }
            Session::put('iam_req_errors', []);
        } catch (Throwable $e) {
            Session::put('iam_req_errors', [$e->getMessage()]);
        }

        Response::redirect(Url::to('/admin/iam/requests/' . $id));
    }
}
