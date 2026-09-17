<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf,Database,Request,Response,Session,Url,View};
use EasyHelp\Services\{AuthService,DeathService};
use EasyHelp\Validators\DeathValidator;
use Throwable;

final class DeathController
{
    public function index(Request$r):string
    {
        $pdo=Database::connection();$status=trim((string)$r->input('status',''));$search=trim((string)$r->input('q',''));$scopes=AuthService::user()['scopes'];$where=[];$params=[];
        if($status!==''){$where[]='n.status=:status';$params['status']=$status;}if($search!==''){$where[]='(n.notification_number LIKE :search OR n.deceased_first_name LIKE :search OR n.deceased_last_name LIKE :search)';$params['search']='%'.$search.'%';}
        if(!AuthService::can('deaths.approve')&&($scopes['districts']??[])!==[]){$ids=implode(',',array_map('intval',$scopes['districts']));$where[]="n.district_id IN({$ids})";}
        $q=$pdo->prepare('SELECT n.*,d.name district FROM death_notifications n JOIN districts d ON d.id=n.district_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY n.created_at DESC LIMIT 100');$q->execute($params);
        $recordSql='SELECT d.*,c.first_name,c.last_name,x.name district FROM death_records d JOIN citizens c ON c.id=d.deceased_citizen_id JOIN districts x ON x.id=d.district_id';
        if(!AuthService::can('deaths.approve')&&($scopes['districts']??[])!==[])$recordSql.=' WHERE d.district_id IN('.implode(',',array_map('intval',$scopes['districts'])).')';$recordSql.=' ORDER BY d.created_at DESC LIMIT 100';
        return View::render('registrar/deaths/index',['title'=>'Death registrations','notifications'=>$q->fetchAll(),'records'=>$pdo->query($recordSql)->fetchAll(),'status'=>$status,'search'=>$search,'errors'=>Session::get('death_errors',[])],'layouts/app');
    }
    public function create():string
    {
        $pdo=Database::connection();$s=AuthService::user()['scopes'];$districts=($s['districts']??[])!==[]?'SELECT * FROM districts WHERE id IN('.implode(',',array_map('intval',$s['districts'])).')':'SELECT * FROM districts WHERE is_active=1 ORDER BY name';
        $facilities=($s['health_facilities']??[])!==[]?'SELECT h.id,i.name FROM health_facilities h JOIN institutions i ON i.id=h.institution_id WHERE h.id IN('.implode(',',array_map('intval',$s['health_facilities'])).')':'SELECT h.id,i.name FROM health_facilities h JOIN institutions i ON i.id=h.institution_id WHERE h.status="ACTIVE" ORDER BY i.name';
        return View::render('registrar/deaths/create',['title'=>'New death notification','districts'=>$pdo->query($districts)->fetchAll(),'chiefdoms'=>$pdo->query('SELECT * FROM chiefdoms WHERE is_active=1 ORDER BY name')->fetchAll(),'towns'=>$pdo->query('SELECT * FROM towns WHERE is_active=1 ORDER BY name')->fetchAll(),'facilities'=>$pdo->query($facilities)->fetchAll(),'causes'=>$pdo->query('SELECT * FROM death_causes WHERE is_active=1 ORDER BY category')->fetchAll(),'csrf'=>Csrf::token(),'errors'=>Session::get('death_errors',[])],'layouts/app');
    }
    public function store(Request$r):void
    {
        if(!$this->csrf($r))return;$data=$_POST;$errors=DeathValidator::notification($data);if($errors){Session::put('death_errors',$errors);Response::redirect(Url::to('/deaths/create'));return;}
        try{$id=(new DeathService())->createDraft($data,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);Session::put('death_errors',[]);Response::redirect(Url::to('/deaths/'.$id));}catch(Throwable$e){Session::put('death_errors',[$e->getMessage()]);Response::redirect(Url::to('/deaths/create'));}
    }
    public function show(int$id):string
    {
        $pdo=Database::connection();$q=$pdo->prepare('SELECT n.*,d.name district,i.first_name informant_first,i.last_name informant_last,dc.category cause_category FROM death_notifications n JOIN districts d ON d.id=n.district_id JOIN informants i ON i.id=n.informant_id LEFT JOIN death_causes dc ON dc.id=n.death_cause_id WHERE n.id=:id');$q->execute(['id'=>$id]);$n=$q->fetch();if(!$n)throw new \DomainException('Notification not found.');
        $s=AuthService::user()['scopes'];if(!AuthService::can('deaths.approve')&&($s['districts']??[])!==[]&&!in_array((int)$n['district_id'],$s['districts'],true))throw new \DomainException('Notification is outside your district assignment.');if(($s['health_facilities']??[])!==[]&&(!$n['health_facility_id']||!in_array((int)$n['health_facility_id'],$s['health_facilities'],true)))throw new \DomainException('Notification is outside your facility assignment.');
        $record=$pdo->prepare('SELECT d.*,c.first_name,c.last_name FROM death_records d JOIN citizens c ON c.id=d.deceased_citizen_id WHERE d.death_notification_id=:id');$record->execute(['id'=>$id]);
        $user=AuthService::user();
        if($user){$pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary) VALUES(?,"RECORD_VIEW","death_notifications",?,"view","SUCCESS",?)')->execute([(int)$user['user_id'],(string)$id,"Death notification #{$id} viewed."]);}
        return View::render('registrar/deaths/show',['title'=>'Death notification','notification'=>$n,'record'=>$record->fetch()?:null,'csrf'=>Csrf::token(),'errors'=>Session::get('death_errors',[])],'layouts/app');
    }
    public function submit(Request$r):void{if(!$this->csrf($r))return;$id=(int)$r->input('id');try{(new DeathService())->submit($id,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);}catch(Throwable$e){Session::put('death_errors',[$e->getMessage()]);}Response::redirect(Url::to('/deaths/'.$id));}
    public function accept(Request$r):void{if(!$this->csrf($r))return;$id=(int)$r->input('id');try{(new DeathService())->accept($id,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);}catch(Throwable$e){Session::put('death_errors',[$e->getMessage()]);}Response::redirect(Url::to('/deaths/'.$id));}
    public function decide(Request$r):void{if(!$this->csrf($r))return;$id=(int)$r->input('record_id');$action=(string)$r->input('action');$reason=(string)$r->input('reason');try{$errors=DeathValidator::decision($action,$reason);if($errors)throw new \DomainException($errors[0]);(new DeathService())->decide($id,$action,$reason,(int)AuthService::user()['user_id']);}catch(Throwable$e){Session::put('death_errors',[$e->getMessage()]);}$notification=(int)Database::connection()->query("SELECT death_notification_id FROM death_records WHERE id={$id}")->fetchColumn();Response::redirect(Url::to('/deaths/'.$notification));}
    private function csrf(Request$r):bool{if(Csrf::verify($r->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;}
}

