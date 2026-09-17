<?php
declare(strict_types=1);
namespace EasyHelp\Middleware;

use EasyHelp\Core\Response;
use EasyHelp\Core\Url;
use EasyHelp\Services\AuthService;

final class AuthMiddleware
{
    public static function handle(): bool
    {
        if (AuthService::check()) {
            if ((bool)\EasyHelp\Core\Config::get('security.mfa_required', false) && !\EasyHelp\Core\Session::get('mfa_verified',false)) {
                Response::redirect(Url::to('/mfa'));
                return false;
            }
            return true;
        }
        Response::redirect(Url::to('/login'));
        return false;
    }
}
