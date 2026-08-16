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
use EasyHelp\Services\IamService;
use EasyHelp\Validators\IamValidator;
use Throwable;

final class IamController
{
    public function index(): string
    {
        $pdo = Database::connection();
        return View::render('admin/iam', [
            'title' => 'Organizational IAM',
            'institutions' => $pdo->query('SELECT id,code,name,institution_type FROM institutions WHERE status="ACTIVE" ORDER BY name')->fetchAll(),
            'departments' => $pdo->query('SELECT d.*,i.name institution FROM organization_departments d JOIN institutions i ON i.id=d.institution_id ORDER BY i.name,d.name')->fetchAll(),
            'positions' => $pdo->query('SELECT p.*,i.name institution,d.name department FROM organization_positions p JOIN institutions i ON i.id=p.institution_id LEFT JOIN organization_departments d ON d.id=p.department_id ORDER BY i.name,p.title')->fetchAll(),
            'users' => $pdo->query('SELECT id,username,first_name,last_name,institution_id FROM users WHERE deleted_at IS NULL ORDER BY last_name,first_name')->fetchAll(),
            'employment' => $pdo->query('SELECT e.*,u.username,u.first_name,u.last_name,i.name institution,d.name department,p.title position_title
                FROM user_employment_profiles e JOIN users u ON u.id=e.user_id JOIN institutions i ON i.id=e.institution_id
                LEFT JOIN organization_departments d ON d.id=e.department_id LEFT JOIN organization_positions p ON p.id=e.position_id
                ORDER BY i.name,u.last_name,u.first_name')->fetchAll(),
            'administrators' => $pdo->query('SELECT oa.*,u.username,u.first_name,u.last_name,i.name institution
                FROM organization_administrators oa JOIN users u ON u.id=oa.user_id JOIN institutions i ON i.id=oa.institution_id
                WHERE oa.revoked_at IS NULL ORDER BY i.name,u.last_name')->fetchAll(),
            'csrf' => Csrf::token(),
            'errors' => Session::get('iam_errors', []),
            'success' => Session::get('iam_success'),
        ], 'layouts/app');
    }

    public function store(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title'=>'Request expired'], 'layouts/app'), 419);
            return;
        }
        $type = (string) $request->input('type');
        $data = $_POST;
        $errors = match ($type) {
            'department' => IamValidator::department($data),
            'position' => IamValidator::position($data),
            'employment' => IamValidator::employment($data),
            'administrator' => ((int) ($data['institution_id'] ?? 0) > 0 && (int) ($data['user_id'] ?? 0) > 0) ? [] : ['Organization and user are required.'],
            default => ['Invalid IAM action.'],
        };
        if ($errors) {
            Session::put('iam_errors', $errors);
            Response::redirect(Url::to('/admin/iam'));
            return;
        }
        try {
            $service = new IamService();
            $actor = (int) AuthService::user()['user_id'];
            match ($type) {
                'department' => $service->createDepartment($data, $actor),
                'position' => $service->createPosition($data, $actor),
                'employment' => $service->saveEmployment($data, $actor),
                'administrator' => $service->assignOrganizationAdministrator((int) $data['institution_id'], (int) $data['user_id'], $actor),
            };
            Session::put('iam_errors', []);
            Session::put('iam_success', 'Organizational IAM information saved.');
        } catch (Throwable $exception) {
            Session::put('iam_errors', [$exception->getMessage()]);
        }
        Response::redirect(Url::to('/admin/iam'));
    }
}
