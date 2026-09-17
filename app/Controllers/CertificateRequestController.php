<?php
declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf, Request, Response, Session, Url, View};
use EasyHelp\Services\CertificateRequestService;
use DomainException;
use Throwable;

final class CertificateRequestController
{
    public function index(Request $request): string
    {
        $status = $request->input('status', '');
        $page = filter_var($request->input('page', 1), FILTER_VALIDATE_INT) ?: 1;
        $error = null;
        try { $data = (new CertificateRequestService())->listing(is_string($status) ? $status : 'invalid', $page); }
        catch (DomainException $e) {
            $data = (new CertificateRequestService())->listing();
            $error = $e->getMessage();
        }
        return View::render('registrar/certificates/requests', $data + ['title' => 'Certificate requests', 'error' => $error], 'layouts/app');
    }

    public function show(int $id): ?string
    {
        try { $data = (new CertificateRequestService())->details($id); }
        catch (DomainException $e) {
            Response::html(View::render('errors/404', ['title' => 'Request not found'], 'layouts/app'), 404);
            return null;
        }
        $feedback = Session::get('certificate_request_feedback', []);
        Session::put('certificate_request_feedback', []);
        return View::render('registrar/certificates/request', $data + [
            'title' => 'Review certificate request', 'csrf' => Csrf::token(),
            'feedback' => ($feedback['id'] ?? null) === $id ? $feedback : [],
        ], 'layouts/app');
    }

    public function update(Request $request, int $id): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }
        try {
            (new CertificateRequestService())->transition($id, $_POST);
            $feedback = ['success' => true, 'message' => 'Request updated successfully.'];
        } catch (DomainException $e) {
            $feedback = ['success' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Certificate request update failed: ' . $e->getMessage());
            $feedback = ['success' => false, 'message' => 'The request could not be updated. Please try again.'];
        }
        Session::put('certificate_request_feedback', $feedback + ['id' => $id]);
        Response::redirect(Url::to('/certificate-requests/' . $id));
    }
}
