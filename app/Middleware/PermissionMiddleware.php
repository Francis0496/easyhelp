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
        if (AuthService::can($permission)) {
            if (in_array($permission,['births.view','deaths.view','citizens.view'],true)) {
                $user=AuthService::user();
                $national=AuthService::can('births.approve')||AuthService::can('deaths.approve');
                if (!$national && empty($user['scopes']['districts'])) {
                    Response::html(View::render('errors/403',['title'=>'District assignment required'],'layouts/app'),403);
                    return false;
                }
                if (($_SERVER['REQUEST_METHOD']??'GET')==='GET') {
                    $path=\EasyHelp\Core\Request::capture()->path();
                    \EasyHelp\Core\Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,action,outcome,summary) VALUES(?,"RECORD_ACCESS",?,"view","SUCCESS",?)')->execute([$user['user_id'],explode('.',$permission)[0],'Authorized record page requested: '.substr($path,0,150)]);
                }
            }
            return true;
        }
        Response::html(View::render('errors/403', ['title'=>'Access denied'], 'layouts/app'), 403);
        return false;
    }
}
