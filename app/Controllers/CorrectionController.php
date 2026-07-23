<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;
use EasyHelp\Core\{Csrf,Request,Response,Session,Url,View};
use EasyHelp\Services\{AuthService,CorrectionService};
use EasyHelp\Validators\CorrectionValidator;
use Throwable;

final class CorrectionController
{
    public function index():string
    {
        $this->authorizeView();$user=AuthService::user();$national=AuthService::can('births.approve')||AuthService::can('deaths.approve');
        return View::render('registrar/corrections/index',['title'=>'Correction requests','corrections'=>(new CorrectionService())->list($user['scopes']['districts'],$national),'errors'=>Session::get('correction_errors',[])],'layouts/app');
    }
    public function show(int$id):string
    {
        $this->authorizeView();$user=AuthService::user();$national=AuthService::can('births.approve')||AuthService::can('deaths.approve');
        return View::render('registrar/corrections/show',['title'=>'Correction request','correction'=>(new CorrectionService())->details($id,$user['scopes']['districts'],$national),'csrf'=>Csrf::token(),'errors'=>Session::get('correction_errors',[])],'layouts/app');
    }
    public function store(Request$r):void
    {
        if(!$this->csrf($r))return;$data=$_POST;$errors=CorrectionValidator::request($data);$type=strtolower((string)($data['record_type']??''));
        try{if($errors)throw new \DomainException($errors[0]);if($type==='birth'&&!AuthService::can('births.correct'))throw new \DomainException('Birth correction permission is required.');if($type==='death'&&!AuthService::can('deaths.correct'))throw new \DomainException('Death correction permission is required.');
            $id=(new CorrectionService())->request($type,(int)$data['record_id'],(string)$data['reason'],[(string)$data['field_name']=>(string)$data['new_value']],(int)AuthService::user()['user_id'],AuthService::user()['scopes']);Session::put('correction_errors',[]);Response::redirect(Url::to('/corrections/'.$id));
        }catch(Throwable$e){Session::put('correction_errors',[$e->getMessage()]);Response::redirect(Url::to('/corrections'));}
    }
    public function decide(Request$r):void
    {
        if(!$this->csrf($r))return;$id=(int)$r->input('id');$data=$_POST;$errors=CorrectionValidator::decision($data);
        try{if($errors)throw new \DomainException($errors[0]);$correction=(new CorrectionService())->details($id,AuthService::user()['scopes'],true);$type=$correction['birth_record_id']?'birth':'death';if(!AuthService::can($type.'s.approve'))throw new \DomainException(ucfirst($type).' approval permission is required.');
            (new CorrectionService())->decide($id,(string)$data['action'],(string)$data['review_notes'],(int)AuthService::user()['user_id']);Session::put('correction_errors',[]);
        }catch(Throwable$e){Session::put('correction_errors',[$e->getMessage()]);}Response::redirect(Url::to('/corrections/'.$id));
    }
    private function authorizeView():void{if(!AuthService::can('births.correct')&&!AuthService::can('deaths.correct')&&!AuthService::can('births.approve')&&!AuthService::can('deaths.approve'))throw new \DomainException('Correction access is not permitted.');}
    private function csrf(Request$r):bool{if(Csrf::verify($r->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/app'),419);return false;}
}
