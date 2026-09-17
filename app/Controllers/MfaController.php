<?php

declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf, Request, Response, Session, Url, View};
use EasyHelp\Services\{AuthService, MfaService};

final class MfaController
{
    public function show(): ?string
    {
        if (!AuthService::check()) {
            Response::redirect(Url::to('/login'));
            return null;
        }
        $userId = (int) AuthService::user()['user_id'];
        $mfaService = new MfaService();
        $secret = $mfaService->enrollment($userId);
        $recoveryCodes = Session::get('mfa_recovery_codes', []);
        $unusedCount = $mfaService->unusedRecoveryCodesCount($userId);

        return View::render('auth/mfa', [
            'title' => 'Authenticator verification',
            'secret' => $secret,
            'recovery_codes' => $recoveryCodes,
            'unused_count' => $unusedCount,
            'csrf' => Csrf::token(),
            'error' => Session::get('mfa_error'),
        ], 'layouts/guest');
    }

    public function verify(Request $request): void
    {
        if (!AuthService::check()) {
            Response::redirect(Url::to('/login'));
            return;
        }
        if (!Csrf::verify($request->input('_token'))) {
            Response::html('Request expired.', 419);
            return;
        }
        $userId = (int) AuthService::user()['user_id'];
        $ok = (new MfaService())->verify($userId, trim((string) $request->input('code')));
        if ($ok) {
            Session::regenerate();
            Session::put('mfa_verified', true);
            Session::put('mfa_error', null);
        } else {
            Session::put('mfa_error', 'Code could not be verified. After five failures, wait 15 minutes.');
        }
        Response::redirect(Url::to($ok ? '/dashboard' : '/mfa'));
    }

    public function showRecover(): ?string
    {
        if (!AuthService::check()) {
            Response::redirect(Url::to('/login'));
            return null;
        }
        return View::render('auth/mfa-recover', [
            'title' => 'MFA Recovery',
            'csrf' => Csrf::token(),
            'error' => Session::get('mfa_recover_error'),
        ], 'layouts/guest');
    }

    public function verifyRecover(Request $request): void
    {
        if (!AuthService::check()) {
            Response::redirect(Url::to('/login'));
            return;
        }
        if (!Csrf::verify($request->input('_token'))) {
            Response::html('Request expired.', 419);
            return;
        }
        $userId = (int) AuthService::user()['user_id'];
        $code = trim((string) $request->input('recovery_code'));
        $ok = (new MfaService())->verifyRecoveryCode($userId, $code);
        if ($ok) {
            Session::regenerate();
            Session::put('mfa_verified', true);
            Session::put('mfa_recover_error', null);
            Session::put('mfa_error', null);
            Response::redirect(Url::to('/dashboard'));
            return;
        }
        Session::put('mfa_recover_error', 'Invalid or already used recovery code. Each code can only be used once.');
        Response::redirect(Url::to('/mfa/recover'));
    }
}
