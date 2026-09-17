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
use EasyHelp\Services\AccessReviewService;
use EasyHelp\Services\AuthService;
use Throwable;

final class AccessReviewController
{
    public function index(Request $request): string
    {
        $service = new AccessReviewService();
        try {
            $data = $service->listing(
                (string) $request->input('decision', ''),
                max(1, (int) $request->input('page', 1))
            );
        } catch (Throwable $e) {
            return View::render('errors/403', ['title' => 'Access denied', 'message' => $e->getMessage()], 'layouts/app');
        }

        $pdo = Database::connection();
        $canCreate = AuthService::can('users.view') && AuthService::can('institutions.manage');

        return View::render('admin/access-reviews', array_merge($data, [
            'title' => 'Access Reviews',
            'csrf' => Csrf::token(),
            'can_create' => $canCreate,
            'institutions' => $canCreate ? $pdo->query("SELECT id,name FROM institutions WHERE status='ACTIVE' ORDER BY name")->fetchAll() : [],
            'reviewers' => $canCreate ? $pdo->query("SELECT id,first_name,last_name,username FROM users WHERE status='ACTIVE' AND deleted_at IS NULL ORDER BY last_name,first_name")->fetchAll() : [],
            'success' => Session::get('access_review_success'),
            'errors' => Session::get('access_review_errors', []),
        ]), 'layouts/app');
    }

    public function store(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }

        try {
            $service = new AccessReviewService();
            $count = $service->createCampaign($_POST);
            Session::put('access_review_errors', []);
            Session::put('access_review_success', "Access review campaign created with {$count} reviews.");
        } catch (Throwable $e) {
            Session::put('access_review_errors', [$e->getMessage()]);
        }

        Response::redirect(Url::to('/admin/iam/reviews'));
    }

    public function show(string $id): string
    {
        $service = new AccessReviewService();
        try {
            $data = $service->details((int) $id);
        } catch (Throwable $e) {
            return View::render('errors/403', ['title' => 'Access denied', 'message' => $e->getMessage()], 'layouts/app');
        }

        return View::render('admin/access-review', array_merge($data, [
            'title' => 'Access Review #' . $id,
            'csrf' => Csrf::token(),
            'success' => Session::get('access_review_success'),
            'errors' => Session::get('access_review_errors', []),
        ]), 'layouts/app');
    }

    public function update(Request $request, string $id): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }

        try {
            $service = new AccessReviewService();
            $decision = (string) $request->input('decision', '');
            $notes = (string) $request->input('decision_notes', '');
            $service->recordDecision((int) $id, $decision, $notes);
            Session::put('access_review_errors', []);
            Session::put('access_review_success', 'Decision recorded.');
        } catch (Throwable $e) {
            Session::put('access_review_errors', [$e->getMessage()]);
        }

        Response::redirect(Url::to('/admin/iam/reviews/' . $id));
    }
}
