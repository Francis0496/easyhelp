<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\{Csrf,Database,Request,Response,Session,Url,View};
use EasyHelp\Services\{AuthService,CitizenService};
use EasyHelp\Validators\CitizenValidator;
use Throwable;

final class CitizenController
{
    public function index(Request$r):string
    {
        $pdo=Database::connection();$q=trim((string)$r->input('q',''));$status=trim((string)$r->input('status',''));$scopes=AuthService::user()['scopes'];$where=[];$params=[];
        if($q!==''){$where[]='(c.citizen_number LIKE :q OR c.first_name LIKE :q OR c.last_name LIKE :q)';$params['q']='%'.$q.'%';}
        if($status!==''){$where[]='c.status=:status';$params['status']=$status;}
        if(!AuthService::can('births.approve')&&!AuthService::can('deaths.approve')&&($scopes['districts']??[])!==[])$where[]='c.district_id IN('.implode(',',array_map('intval',$scopes['districts'])).')';
        $sql='SELECT c.*,d.name district FROM citizens c LEFT JOIN districts d ON d.id=c.district_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY c.created_at DESC LIMIT 100';
        $statement=$pdo->prepare($sql);$statement->execute($params);
        return View::render('registrar/citizens/index',['title'=>'Citizens','citizens'=>$statement->fetchAll(),'search'=>$q,'status'=>$status,'errors'=>Session::get('citizen_errors',[])],'layouts/app');
    }
    public function create():string
    {
        $pdo=Database::connection();$s=AuthService::user()['scopes'];$districts=($s['districts']??[])!==[]?'SELECT * FROM districts WHERE id IN('.implode(',',array_map('intval',$s['districts'])).')':'SELECT * FROM districts WHERE is_active=1 ORDER BY name';
        return View::render('registrar/citizens/create',['title'=>'New citizen','districts'=>$pdo->query($districts)->fetchAll(),'chiefdoms'=>$pdo->query('SELECT * FROM chiefdoms WHERE is_active=1 ORDER BY name')->fetchAll(),'towns'=>$pdo->query('SELECT * FROM towns WHERE is_active=1 ORDER BY name')->fetchAll(),'csrf'=>Csrf::token(),'errors'=>Session::get('citizen_errors',[]),'candidates'=>Session::get('citizen_candidates',[])],'layouts/app');
    }
    public function store(Request$r):void
    {
        if(!$this->csrf($r))return;$data=$_POST;$errors=CitizenValidator::citizen($data);$service=new CitizenService();
        if(!$errors){$candidates=$service->candidates(trim($data['first_name']),trim($data['last_name']),$data['date_of_birth']?:null);if($candidates){$errors[]='Possible matching citizens were found. Review them before creating another profile.';Session::put('citizen_candidates',$candidates);}}
        if($errors){Session::put('citizen_errors',$errors);Response::redirect(Url::to('/citizens/create'));return;}
        try{$id=$service->create($data,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);Session::put('citizen_errors',[]);Session::put('citizen_candidates',[]);Response::redirect(Url::to('/citizens/'.$id));}
        catch(Throwable$e){Session::put('citizen_errors',[$e->getMessage()]);Response::redirect(Url::to('/citizens/create'));}
    }
    public function show(int$id):string
    {
        $service=new CitizenService();$national=AuthService::can('births.approve')||AuthService::can('deaths.approve');$citizen=$service->profile($id,AuthService::user()['scopes'],$national);$pdo=Database::connection();
        $rel=$pdo->prepare('SELECT r.*,c.citizen_number,c.first_name,c.last_name FROM citizen_relationships r JOIN citizens c ON c.id=r.related_citizen_id WHERE r.citizen_id=:id ORDER BY r.relationship_type,c.last_name');$rel->execute(['id'=>$id]);
        $birth=$pdo->prepare('SELECT * FROM birth_records WHERE child_citizen_id=:cid OR mother_citizen_id=:mid OR father_citizen_id=:fid ORDER BY registration_date DESC');$birth->execute(['cid'=>$id,'mid'=>$id,'fid'=>$id]);
        $death=$pdo->prepare('SELECT * FROM death_records WHERE deceased_citizen_id=:id ORDER BY registration_date DESC');$death->execute(['id'=>$id]);
        $possible=$pdo->prepare('SELECT id,citizen_number,first_name,last_name,date_of_birth FROM citizens WHERE id<>:id AND SOUNDEX(first_name)=SOUNDEX(:first) AND SOUNDEX(last_name)=SOUNDEX(:last) LIMIT 10');$possible->execute(['id'=>$id,'first'=>$citizen['first_name'],'last'=>$citizen['last_name']]);
        $user=AuthService::user();
        if($user){$pdo->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary) VALUES(?,"RECORD_VIEW","citizens",?,"view","SUCCESS",?)')->execute([(int)$user['user_id'],(string)$id,"Citizen profile #{$id} viewed."]);}
        return View::render('registrar/citizens/show',['title'=>'Citizen profile','citizen'=>$citizen,'relationships'=>$rel->fetchAll(),'births'=>$birth->fetchAll(),'deaths'=>$death->fetchAll(),'possible'=>$possible->fetchAll(),'csrf'=>Csrf::token(),'errors'=>Session::get('citizen_errors',[])],'layouts/app');
    }
    public function relationship(Request$r):void
    {
        if(!$this->csrf($r))return;$id=(int)$r->input('citizen_id');$data=$_POST;$errors=CitizenValidator::relationship($data);
        try{if($errors)throw new \DomainException($errors[0]);(new CitizenService())->addRelationship($id,(int)$r->input('related_citizen_id'),(string)$r->input('relationship_type'),$r->input('valid_from')?:null,$r->input('valid_to')?:null,(int)AuthService::user()['user_id'],AuthService::user()['scopes']);}
        catch(Throwable$e){Session::put('citizen_errors',[$e->getMessage()]);}Response::redirect(Url::to('/citizens/'.$id));
    }
    public function correction(Request$r):void
    {
        if(!$this->csrf($r))return;$citizen=(int)$r->input('citizen_id');$type=(string)$r->input('record_type');
        try{if($type==='birth'&&!AuthService::can('births.correct'))throw new \DomainException('Birth correction permission is required.');if($type==='death'&&!AuthService::can('deaths.correct'))throw new \DomainException('Death correction permission is required.');
            (new CitizenService())->requestCorrection($type,(int)$r->input('record_id'),(string)$r->input('reason'),['requested_summary'=>(string)$r->input('requested_changes')],(int)AuthService::user()['user_id'],AuthService::user()['scopes']);
        }catch(Throwable$e){Session::put('citizen_errors',[$e->getMessage()]);}Response::redirect(Url::to('/citizens/'.$citizen));
    }
    private function csrf(Request$r):bool{if(Csrf::verify($r->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;}
}

