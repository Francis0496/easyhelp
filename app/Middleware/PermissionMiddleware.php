<?php
declare(strict_types=1);
namespace EasyHelp\Middleware;

use EasyHelp\Core\Response;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

final class PermissionMiddleware
{
    public static function handle(string $permission): bool
    {
        if (!AuthMiddleware::handle()) return false;
        if (AuthService::can($permission)) return true;
        Response::html(View::render('errors/403', ['title'=>'Access denied'], 'layouts/app'), 403);
        return false;
    }
}

