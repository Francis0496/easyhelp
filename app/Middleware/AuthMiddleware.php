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
        if (AuthService::check()) return true;
        Response::redirect(Url::to('/login'));
        return false;
    }
}

