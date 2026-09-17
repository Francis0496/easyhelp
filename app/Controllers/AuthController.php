<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Request;
use EasyHelp\Core\Response;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

final class AuthController
{
    public function show(): ?string
    {
        if (AuthService::check()) {
            Response::redirect(Url::to('/dashboard'));
            return null;
        }
        $notice = Session::get('login_notice');
        Session::put('login_notice', null);
        return View::render('auth/login', ['title'=>'Sign in','csrf'=>Csrf::token(),'error'=>null,'notice'=>$notice], 'layouts/guest');
    }

    public function login(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title'=>'Request expired'], 'layouts/guest'), 419);
            return;
        }
        $identifier = trim((string)$request->input('identifier', ''));
        $password = (string)$request->input('password', '');
        if ($identifier === '' || $password === '' || !(new AuthService())->attempt($identifier, $password, $request->ipAddress(), $request->userAgent())) {
            Response::html(View::render('auth/login', ['title'=>'Sign in','csrf'=>Csrf::token(),'error'=>'The credentials could not be verified.'], 'layouts/guest'), 422);
            return;
        }
        Response::redirect(Url::to('/dashboard'));
    }

    public function logout(Request $request): void
    {
        if (!Csrf::verify($request->input('_token'))) {
            Response::html(View::render('errors/419', ['title'=>'Request expired'], 'layouts/guest'), 419);
            return;
        }
        (new AuthService())->logout();
        Response::redirect(Url::to('/login'));
    }
}

