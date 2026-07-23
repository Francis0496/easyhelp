<?php
declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf,Request,Response,Session,Url,View};
use EasyHelp\Services\{AgencyVerificationService,AuthService};
use EasyHelp\Validators\AgencyVerificationValidator;
use Throwable;

final class AgencyController
{
    public function index(): string
    {
        $user = AuthService::user();
        $service = new AgencyVerificationService();
        return View::render('agency/index', [
            'title' => 'Agency verification',
            'agencies' => $service->agencies($user['scopes']['government_agencies']),
            'history' => $service->history((int) $user['user_id'], $user['scopes']['government_agencies'], AuthService::can('agencies.history')),
            'csrf' => Csrf::token(),
            'errors' => Session::get('agency_errors', []),
            'result' => Session::get('agency_result'),
        ], 'layouts/app');
    }

    public function verify(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title' => 'Request expired'], 'layouts/app'), 419);
            return;
        }
        $data = $_POST;
        $errors = AgencyVerificationValidator::validate($data);
        if ($errors) {
            Session::put('agency_errors', $errors);
            Session::put('agency_result', null);
            Response::redirect(Url::to('/agency'));
            return;
        }
        try {
            $user = AuthService::user();
            $result = (new AgencyVerificationService())->verify(
                $data,
                (int) $user['user_id'],
                $user['scopes']['government_agencies'],
                $request->ipAddress(),
                $request->userAgent()
            );
            Session::put('agency_errors', []);
            Session::put('agency_result', $result);
        } catch (Throwable $exception) {
            Session::put('agency_errors', [$exception->getMessage()]);
            Session::put('agency_result', null);
        }
        Response::redirect(Url::to('/agency'));
    }
}
