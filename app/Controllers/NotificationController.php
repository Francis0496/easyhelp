<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;
use EasyHelp\Core\{Csrf,Request,Response,Url,View};
use EasyHelp\Services\{AuthService,NotificationService};
use Throwable;

final class NotificationController
{
    public function index():string
    {
        $user=(int)AuthService::user()['user_id'];$service=new NotificationService();
        return View::render('auth/notifications',['title'=>'Notifications','notifications'=>$service->inbox($user),'unread'=>$service->unread($user),'csrf'=>Csrf::token()],'layouts/app');
    }
    public function read(Request$r):void
    {
        if(!Csrf::verify($r->input('_token'))){Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return;}
        $service=new NotificationService();$user=(int)AuthService::user()['user_id'];$url='/notifications';
        try{if((string)$r->input('all')==='1')$service->markAllRead($user);else{$id=(int)$r->input('id');$service->markRead($id,$user);$candidate=(string)$r->input('action_url','');if(preg_match('#^/[A-Za-z0-9/_-]+$#',$candidate))$url=$candidate;}}catch(Throwable){}
        Response::redirect(Url::to($url));
    }
}
