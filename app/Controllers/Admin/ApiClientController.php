<?php
declare(strict_types=1);
namespace EasyHelp\Controllers\Admin;
use EasyHelp\Core\{Csrf,Database,Request,Response,Session,Url,View};
use EasyHelp\Services\{ApiClientService,AuthService};
use Throwable;

final class ApiClientController
{
    public function index():string
    {
        $pdo=Database::connection();
        return View::render('admin/api-clients',['title'=>'API clients','csrf'=>Csrf::token(),
            'agencies'=>$pdo->query('SELECT ga.id,i.name FROM government_agencies ga JOIN institutions i ON i.id=ga.institution_id WHERE ga.status="ACTIVE" ORDER BY i.name')->fetchAll(),
            'scopes'=>$pdo->query('SELECT id,name,description FROM api_scopes WHERE is_active=1 ORDER BY name')->fetchAll(),
            'clients'=>$pdo->query('SELECT c.*,i.name agency_name,GROUP_CONCAT(DISTINCT s.name ORDER BY s.name SEPARATOR ", ") scopes
                FROM api_clients c JOIN government_agencies ga ON ga.id=c.government_agency_id JOIN institutions i ON i.id=ga.institution_id
                LEFT JOIN api_client_scopes cs ON cs.api_client_id=c.id LEFT JOIN api_scopes s ON s.id=cs.api_scope_id GROUP BY c.id ORDER BY c.created_at DESC')->fetchAll(),
            'tokens'=>$pdo->query('SELECT t.id,t.api_client_id,t.token_prefix,t.status,t.expires_at,t.last_used_at,c.name client_name FROM api_tokens t JOIN api_clients c ON c.id=t.api_client_id ORDER BY t.created_at DESC LIMIT 100')->fetchAll(),
            'issuedToken'=>Session::get('issued_api_token'),'errors'=>Session::get('api_client_errors',[])],'layouts/app');
    }
    public function create(Request$r):void
    {
        if(!$this->csrf($r))return;try{(new ApiClientService())->create($_POST,(int)AuthService::user()['user_id']);Session::put('api_client_errors',[]);}catch(Throwable$e){Session::put('api_client_errors',[$e->getMessage()]);}
        Session::put('issued_api_token',null);Response::redirect(Url::to('/admin/api-clients'));
    }
    public function token(Request$r):void
    {
        if(!$this->csrf($r))return;try{$token=(new ApiClientService())->issueToken((int)$r->input('client_id'),(int)AuthService::user()['user_id'],(int)$r->input('days',90));Session::put('issued_api_token',$token);Session::put('api_client_errors',[]);}catch(Throwable$e){Session::put('api_client_errors',[$e->getMessage()]);}
        Response::redirect(Url::to('/admin/api-clients'));
    }
    public function revoke(Request$r):void
    {
        if(!$this->csrf($r))return;try{(new ApiClientService())->revokeToken((int)$r->input('token_id'),(int)AuthService::user()['user_id']);Session::put('api_client_errors',[]);}catch(Throwable$e){Session::put('api_client_errors',[$e->getMessage()]);}
        Session::put('issued_api_token',null);Response::redirect(Url::to('/admin/api-clients'));
    }
    private function csrf(Request$r):bool{if(Csrf::verify($r->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;}
}
