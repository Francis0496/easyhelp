<?php
declare(strict_types=1);
namespace EasyHelp\Controllers\Admin;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Database;
use EasyHelp\Core\Request;
use EasyHelp\Core\Response;
use EasyHelp\Core\Session;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\AdminService;
use EasyHelp\Services\AuthService;
use EasyHelp\Validators\AdminValidator;
use Throwable;

final class AdminController
{
    public function dashboard(): string
    {
        $pdo=Database::connection();
        $counts=[];
        foreach(['users','institutions','districts','health_facilities','roles','audit_logs'] as $table)$counts[$table]=(int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        return View::render('admin/dashboard',['title'=>'Administration','counts'=>$counts],'layouts/app');
    }

    public function users(Request $request): string
    {
        $page=max(1,(int)$request->input('page',1));$search=trim((string)$request->input('q',''));$offset=($page-1)*10;
        $pdo=Database::connection();
        $where=$search!==''?'WHERE u.username LIKE :search OR u.email LIKE :search OR u.last_name LIKE :search':'';
        $q=$pdo->prepare("SELECT u.id,u.username,u.email,u.first_name,u.last_name,u.status,i.name institution,
            GROUP_CONCAT(DISTINCT r.display_name ORDER BY r.display_name SEPARATOR ', ') roles,
            (SELECT COUNT(*) FROM user_mfa um WHERE um.user_id=u.id AND um.confirmed_at IS NOT NULL) has_mfa
            FROM users u LEFT JOIN institutions i ON i.id=u.institution_id
            LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id
            {$where} GROUP BY u.id ORDER BY u.created_at DESC LIMIT 10 OFFSET {$offset}");
        $search!==''?$q->execute(['search'=>'%'.$search.'%']):$q->execute();
        return View::render('admin/users',['title'=>'Users','users'=>$q->fetchAll(),'roles'=>$pdo->query('SELECT id,display_name FROM roles ORDER BY display_name')->fetchAll(),
            'institutions'=>$pdo->query('SELECT id,name FROM institutions WHERE status="ACTIVE" ORDER BY name')->fetchAll(),
            'csrf'=>Csrf::token(),'errors'=>Session::get('admin_errors',[]),'success'=>Session::get('admin_success'),'page'=>$page,'search'=>$search],'layouts/app');
    }

    public function resetMfa(Request $request): void
    {
        if(!$this->csrf($request))return;
        $targetUserId = (int) $request->input('user_id');
        $actorId = (int) AuthService::user()['user_id'];
        try {
            (new \EasyHelp\Services\MfaService())->resetMfa($targetUserId, $actorId);
            Session::put('admin_errors', []);
            Session::put('admin_success', 'User MFA has been successfully reset. The user will be prompted to re-enroll on next sign in.');
        } catch (Throwable $e) {
            Session::put('admin_errors', [$e->getMessage()]);
        }
        Response::redirect(Url::to('/admin/users'));
    }

    public function createUser(Request $request): void
    {
        if(!$this->csrf($request))return;
        $data=['username'=>$request->input('username'),'email'=>$request->input('email'),'first_name'=>$request->input('first_name'),
            'last_name'=>$request->input('last_name'),'password'=>$request->input('password'),'role_id'=>$request->input('role_id'),
            'institution_id'=>$request->input('institution_id'),'phone'=>$request->input('phone')];
        $errors=AdminValidator::user($data);
        if($errors){Session::put('admin_errors',$errors);Response::redirect(Url::to('/admin/users'));return;}
        try{(new AdminService())->createUser($data,(int)AuthService::user()['user_id']);Session::put('admin_errors',[]);}
        catch(Throwable $e){Session::put('admin_errors',['Unable to create the user. The username or email may already exist.']);}
        Response::redirect(Url::to('/admin/users'));
    }

    public function userStatus(Request $request): void
    {
        if(!$this->csrf($request))return;
        try{(new AdminService())->setUserStatus((int)$request->input('user_id'),(string)$request->input('status'),(int)AuthService::user()['user_id']);}
        catch(Throwable $e){Session::put('admin_errors',[$e->getMessage()]);}
        Response::redirect(Url::to('/admin/users'));
    }

    public function roles(): string
    {
        $pdo=Database::connection();
        return View::render('admin/roles',['title'=>'Roles and permissions','roles'=>$pdo->query('SELECT * FROM roles ORDER BY display_name')->fetchAll(),
            'permissions'=>$pdo->query('SELECT * FROM permissions ORDER BY module,name')->fetchAll(),
            'grants'=>$pdo->query('SELECT role_id,permission_id FROM role_permissions')->fetchAll(),'csrf'=>Csrf::token()],'layouts/app');
    }

    public function rolePermissions(Request $request): void
    {
        if(!$this->csrf($request))return;
        (new AdminService())->updateRolePermissions((int)$request->input('role_id'),(array)$request->input('permissions',[]),(int)AuthService::user()['user_id']);
        Response::redirect(Url::to('/admin/roles'));
    }

    public function references(): string
    {
        $pdo=Database::connection();
        return View::render('admin/references',['title'=>'Institutions and locations','institutions'=>$pdo->query('SELECT i.*,d.name district FROM institutions i LEFT JOIN districts d ON d.id=i.district_id ORDER BY i.name')->fetchAll(),
            'districts'=>$pdo->query('SELECT * FROM districts ORDER BY name')->fetchAll(),
            'chiefdoms'=>$pdo->query('SELECT c.*,d.name district FROM chiefdoms c JOIN districts d ON d.id=c.district_id ORDER BY d.name,c.name')->fetchAll(),
            'facilities'=>$pdo->query('SELECT h.*,i.name FROM health_facilities h JOIN institutions i ON i.id=h.institution_id ORDER BY i.name')->fetchAll(),'csrf'=>Csrf::token()],'layouts/app');
    }

    public function createReference(Request $request): void
    {
        if(!$this->csrf($request))return;$type=(string)$request->input('type');$data=$_POST;$service=new AdminService();$actor=(int)AuthService::user()['user_id'];
        $validation = in_array($type, ['institution','district','chiefdom'], true) ? AdminValidator::named($data) : [];
        if ($validation) { Session::put('admin_errors', $validation); Response::redirect(Url::to('/admin/references')); return; }
        try{
            if($type==='institution')$service->createInstitution($data,$actor);
            elseif($type==='district')$service->createDistrict($data,$actor);
            elseif($type==='chiefdom')$service->createChiefdom($data,$actor);
            elseif($type==='facility')$service->createFacility($data,$actor);
            else throw new \InvalidArgumentException('Invalid reference type.');
        }catch(Throwable $e){Session::put('admin_errors',['Unable to save reference data. Check required and unique values.']);}
        Response::redirect(Url::to('/admin/references'));
    }

    private function csrf(Request $request): bool
    {
        if(Csrf::verify($request->input('_token')))return true;
        Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;
    }
}
