<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Database;
use EasyHelp\Core\Request;
use EasyHelp\Core\Response;
use EasyHelp\Core\Session;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;
use EasyHelp\Services\BirthService;
use EasyHelp\Validators\BirthValidator;
use Throwable;

final class BirthController
{
    public function index(Request $request): string
    {
        $pdo=Database::connection();$status=trim((string)$request->input('status',''));$search=trim((string)$request->input('q',''));
        $scopes=AuthService::user()['scopes'];$where=[];$params=[];
        if($status!==''){$where[]='n.status=:status';$params['status']=$status;}
        if($search!==''){$where[]='(n.notification_number LIKE :search OR n.child_first_name LIKE :search OR n.child_last_name LIKE :search)';$params['search']='%'.$search.'%';}
        if(!AuthService::can('births.approve')&&($scopes['districts']??[])!==[]){$marks=[];foreach($scopes['districts'] as $i=>$id){$key='d'.$i;$marks[]=':'.$key;$params[$key]=$id;}$where[]='n.district_id IN('.implode(',',$marks).')';}
        $sql='SELECT n.*,d.name district,hf.facility_code FROM birth_notifications n JOIN districts d ON d.id=n.district_id
            LEFT JOIN health_facilities hf ON hf.id=n.health_facility_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY n.created_at DESC LIMIT 100';
        $q=$pdo->prepare($sql);$q->execute($params);
        $recordSql='SELECT b.*,c.first_name,c.last_name,d.name district FROM birth_records b JOIN citizens c ON c.id=b.child_citizen_id JOIN districts d ON d.id=b.district_id';
        if(!AuthService::can('births.approve')&&($scopes['districts']??[])!==[])$recordSql.=' WHERE b.district_id IN('.implode(',',array_map('intval',$scopes['districts'])).')';
        $recordSql.=' ORDER BY b.created_at DESC LIMIT 100';
        return View::render('registrar/births/index',['title'=>'Birth registrations','notifications'=>$q->fetchAll(),
            'records'=>$pdo->query($recordSql)->fetchAll(),
            'csrf'=>Csrf::token(),'errors'=>Session::get('birth_errors',[]),'status'=>$status,'search'=>$search],'layouts/app');
    }

    public function create(): string
    {
        $pdo=Database::connection();$scopes=AuthService::user()['scopes'];
        $districtSql=($scopes['districts']??[])!==[]?'SELECT * FROM districts WHERE id IN('.implode(',',array_map('intval',$scopes['districts'])).') ORDER BY name':'SELECT * FROM districts WHERE is_active=1 ORDER BY name';
        $facilitySql=($scopes['health_facilities']??[])!==[]?'SELECT h.id,i.name FROM health_facilities h JOIN institutions i ON i.id=h.institution_id WHERE h.id IN('.implode(',',array_map('intval',$scopes['health_facilities'])).')':'SELECT h.id,i.name FROM health_facilities h JOIN institutions i ON i.id=h.institution_id WHERE h.status="ACTIVE" ORDER BY i.name';
        return View::render('registrar/births/create',['title'=>'New birth notification','districts'=>$pdo->query($districtSql)->fetchAll(),
            'chiefdoms'=>$pdo->query('SELECT * FROM chiefdoms WHERE is_active=1 ORDER BY name')->fetchAll(),
            'towns'=>$pdo->query('SELECT * FROM towns WHERE is_active=1 ORDER BY name')->fetchAll(),
            'facilities'=>$pdo->query($facilitySql)->fetchAll(),'csrf'=>Csrf::token(),'errors'=>Session::get('birth_errors',[])],'layouts/app');
    }

    public function store(Request $request): void
    {
        if(!$this->csrf($request))return;$data=$_POST;$errors=BirthValidator::notification($data);
        if($errors){Session::put('birth_errors',$errors);Response::redirect(Url::to('/births/create'));return;}
        try{$id=(new BirthService())->createDraft($data,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);Session::put('birth_errors',[]);Response::redirect(Url::to('/births/'.$id));}
        catch(Throwable $e){Session::put('birth_errors',[$e->getMessage()]);Response::redirect(Url::to('/births/create'));}
    }

    public function show(int $id): string
    {
        $pdo=Database::connection();$q=$pdo->prepare('SELECT n.*,d.name district,i.first_name informant_first,i.last_name informant_last,
            m.first_name mother_first,m.last_name mother_last,f.first_name father_first,f.last_name father_last
            FROM birth_notifications n JOIN districts d ON d.id=n.district_id JOIN informants i ON i.id=n.informant_id
            LEFT JOIN citizens m ON m.id=n.mother_citizen_id LEFT JOIN citizens f ON f.id=n.father_citizen_id WHERE n.id=:id');$q->execute(['id'=>$id]);
        $notification=$q->fetch();if(!$notification)throw new \DomainException('Notification not found.');
        $scopes=AuthService::user()['scopes'];
        if(!AuthService::can('births.approve')&&($scopes['districts']??[])!==[]&&!in_array((int)$notification['district_id'],$scopes['districts'],true))throw new \DomainException('Notification is outside your district assignment.');
        if(($scopes['health_facilities']??[])!==[]&&(!$notification['health_facility_id']||!in_array((int)$notification['health_facility_id'],$scopes['health_facilities'],true)))throw new \DomainException('Notification is outside your facility assignment.');
        $record=$pdo->prepare('SELECT b.*,c.first_name,c.last_name FROM birth_records b JOIN citizens c ON c.id=b.child_citizen_id WHERE b.birth_notification_id=:id');$record->execute(['id'=>$id]);
        $user=AuthService::user();
        if($user){$pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary) VALUES(?,"RECORD_VIEW","birth_notifications",?,"view","SUCCESS",?)')->execute([(int)$user['user_id'],(string)$id,"Birth notification #{$id} viewed."]);}
        return View::render('registrar/births/show',['title'=>'Birth notification','notification'=>$notification,'record'=>$record->fetch()?:null,'csrf'=>Csrf::token(),'errors'=>Session::get('birth_errors',[])],'layouts/app');
    }

    public function submit(Request $request): void
    {
        if(!$this->csrf($request))return;$id=(int)$request->input('id');
        try{(new BirthService())->submit($id,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);}catch(Throwable $e){Session::put('birth_errors',[$e->getMessage()]);}
        Response::redirect(Url::to('/births/'.$id));
    }
    public function accept(Request $request): void
    {
        if(!$this->csrf($request))return;$id=(int)$request->input('id');
        try{(new BirthService())->accept($id,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);}catch(Throwable $e){Session::put('birth_errors',[$e->getMessage()]);}
        Response::redirect(Url::to('/births/'.$id));
    }
    public function decide(Request $request): void
    {
        if(!$this->csrf($request))return;$id=(int)$request->input('record_id');$action=(string)$request->input('action');$reason=(string)$request->input('reason');
        $errors=BirthValidator::decision($action,$reason);
        try{if($errors)throw new \DomainException($errors[0]);(new BirthService())->decide($id,$action,$reason,(int)AuthService::user()['user_id']);}
        catch(Throwable $e){Session::put('birth_errors',[$e->getMessage()]);}
        $notification=(int)Database::connection()->query("SELECT birth_notification_id FROM birth_records WHERE id={$id}")->fetchColumn();
        Response::redirect(Url::to('/births/'.$notification));
    }
    private function csrf(Request $request): bool
    {
        if(Csrf::verify($request->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;
    }
}

