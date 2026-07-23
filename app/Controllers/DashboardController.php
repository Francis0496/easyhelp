<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;
use EasyHelp\Services\ReportService;
use EasyHelp\Services\NotificationService;

final class DashboardController
{
    public function index(): string
    {
        $user=AuthService::user();
        $metrics=null;if(AuthService::can('reports.view')){$filters=['from'=>'','to'=>'','district_id'=>0,'status'=>''];$metrics=(new ReportService())->report($filters,$user['scopes']['districts'])['totals'];}
        return View::render('auth/dashboard', ['title'=>'Dashboard','authUser'=>$user,'metrics'=>$metrics,'unread'=>(new NotificationService())->unread((int)$user['user_id']),'csrf'=>Csrf::token()], 'layouts/app');
    }
}

