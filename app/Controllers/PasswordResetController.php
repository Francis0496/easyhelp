<?php

declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Request;
use EasyHelp\Core\Response;
use EasyHelp\Core\Session;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\PasswordResetService;
use Throwable;

final class PasswordResetController
{
    public function showRequest(): string
    {
        return View::render('auth/forgot-password', [
            'title' => 'Reset Password',
            'csrf' => Csrf::token(),
            'success' => Session::get('pwd_reset_success'),
            'dev_token' => Session::get('pwd_reset_token'),
            'error' => Session::get('pwd_reset_error'),
        ], 'layouts/guest');
    }

    public function handleRequest(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html('Request expired.', 419);
            return;
        }

        $identifier = (string) $request->input('identifier', '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        try {
            $service = new PasswordResetService();
            $token = $service->requestReset($identifier, $ip);

            // Generic notice prevents username enumeration
            Session::put('pwd_reset_success', 'If an active account was found with that identifier, password reset instructions have been generated.');
            Session::put('pwd_reset_token', $token); // Provided for development demonstration testing
            Session::put('pwd_reset_error', null);
        } catch (Throwable $e) {
            Session::put('pwd_reset_error', 'An error occurred while processing your request. Please try again.');
        }

        Response::redirect(Url::to('/forgot-password'));
    }

    public function showReset(Request $request): string
    {
        $token = (string) $request->input('token', '');
        $service = new PasswordResetService();
        $record = $service->validateToken($token);

        if (!$record) {
            return View::render('auth/reset-password', [
                'title' => 'Reset Password',
                'valid' => false,
                'error' => 'This password reset link is invalid or has expired. Please request a new link.',
                'token' => '',
                'csrf' => Csrf::token(),
            ], 'layouts/guest');
        }

        return View::render('auth/reset-password', [
            'title' => 'Reset Password',
            'valid' => true,
            'token' => $token,
            'user' => $record,
            'csrf' => Csrf::token(),
            'error' => Session::get('pwd_reset_error'),
        ], 'layouts/guest');
    }

    public function handleReset(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html('Request expired.', 419);
            return;
        }

        $token = (string) $request->input('token', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirmation', '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        if ($password !== $confirm) {
            Session::put('pwd_reset_error', 'Password confirmation does not match.');
            Response::redirect(Url::to('/reset-password?token=' . urlencode($token)));
            return;
        }

        try {
            $service = new PasswordResetService();
            $service->completeReset($token, $password, $ip);
            Session::put('pwd_reset_error', null);
            Session::put('pwd_reset_success', null);
            Session::put('pwd_reset_token', null);
            Session::put('login_notice', 'Your password has been reset successfully. Please sign in with your new password.');
            Response::redirect(Url::to('/login'));
        } catch (Throwable $e) {
            Session::put('pwd_reset_error', $e->getMessage());
            Response::redirect(Url::to('/reset-password?token=' . urlencode($token)));
        }
    }
}
