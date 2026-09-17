<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;
use EasyHelp\Core\{Config,Csrf,Database,Request,Response,Session,Url,View};
use EasyHelp\Services\{AuthService,CertificateService};
use EasyHelp\Validators\CertificateValidator;
use Throwable;

final class CertificateController
{
    public function index():string
    {
        $pdo=Database::connection();return View::render('registrar/certificates/index',['title'=>'Certificates',
            'certificates'=>$pdo->query('SELECT c.*,COALESCE(br.registration_number,dr.registration_number) registration_number
                FROM certificates c LEFT JOIN birth_records br ON br.id=c.birth_record_id LEFT JOIN death_records dr ON dr.id=c.death_record_id ORDER BY c.created_at DESC LIMIT 100')->fetchAll(),
            'births'=>$pdo->query("SELECT id,registration_number FROM birth_records WHERE status='APPROVED' ORDER BY registration_date DESC")->fetchAll(),
            'deaths'=>$pdo->query("SELECT id,registration_number FROM death_records WHERE status='APPROVED' ORDER BY registration_date DESC")->fetchAll(),
            'requests'=>AuthService::can('requests.manage')?$pdo->query('SELECT request_number,certificate_type,requester_name,status,created_at FROM certificate_requests ORDER BY created_at DESC LIMIT 50')->fetchAll():[],
            'csrf'=>Csrf::token(),'errors'=>Session::get('certificate_errors',[])],'layouts/app');
    }
    public function issue(Request$r):void
    {
        if(!$this->csrf($r))return;$parts=explode(':',(string)$r->input('record_reference'),2);$data=['certificate_type'=>$parts[0]??'','record_id'=>(int)($parts[1]??0)];$errors=CertificateValidator::issue($data);
        try{if($errors)throw new \DomainException($errors[0]);$id=(new CertificateService())->issue($data['certificate_type'],(int)$data['record_id'],(int)AuthService::user()['user_id']);Session::put('certificate_errors',[]);Response::redirect(Url::to('/certificates/'.$id));}
        catch(Throwable$e){Session::put('certificate_errors',[$e->getMessage()]);Response::redirect(Url::to('/certificates'));}
    }
    public function show(int$id):string
    {
        $service=new CertificateService();$certificate=$service->details($id);$token=$service->tokenFor($certificate['certificate_number']);
        $user=AuthService::user();
        if($user){Database::connection()->prepare('INSERT INTO audit_logs(user_id,event_type,entity_type,entity_identifier,action,outcome,summary) VALUES(?,"RECORD_VIEW","certificates",?,"view","SUCCESS",?)')->execute([(int)$user['user_id'],(string)$id,"Certificate #{$id} viewed."]);}
        return View::render('registrar/certificates/show',['title'=>'Certificate','certificate'=>$certificate,
            'verificationUrl'=>rtrim((string)Config::get('app.url'),'/').'/verify?token='.urlencode($token),'csrf'=>Csrf::token(),'errors'=>Session::get('certificate_errors',[])],'layouts/app');
    }
    public function revoke(Request$r):void
    {
        if(!$this->csrf($r))return;$id=(int)$r->input('id');try{(new CertificateService())->revoke($id,(string)$r->input('reason'),(int)AuthService::user()['user_id']);}catch(Throwable$e){Session::put('certificate_errors',[$e->getMessage()]);}Response::redirect(Url::to('/certificates/'.$id));
    }
    public function reissue(Request$r):void
    {
        if(!$this->csrf($r))return;try{$id=(new CertificateService())->reissue((int)$r->input('id'),(int)AuthService::user()['user_id']);Response::redirect(Url::to('/certificates/'.$id));}catch(Throwable$e){Session::put('certificate_errors',[$e->getMessage()]);Response::redirect(Url::to('/certificates'));}
    }
    public function verify(Request$r):string
    {
        $token=trim((string)$r->input('token',''));$result=$token!==''?(new CertificateService())->verify($token,'PUBLIC_WEB',$r->ipAddress(),$r->userAgent()):null;
        return View::render('public/verify',['title'=>'Verify certificate','token'=>$token,'result'=>$result],'layouts/guest');
    }
    public function requestForm():string
    {
        return View::render('public/certificate-request',['title'=>'Request certificate','csrf'=>Csrf::token(),'result'=>Session::get('request_result'),'errors'=>Session::get('request_errors',[])],'layouts/guest');
    }
    public function requestStore(Request$r):void
    {
        Session::put('request_result',null);
        if(!$this->csrf($r,'guest'))return;if(time()-(int)Session::get('last_certificate_request_at',0)<5){Session::put('request_errors',['Please wait before submitting another request.']);Response::redirect(Url::to('/certificate-request'));return;}$data=$_POST;$errors=CertificateValidator::request($data);
        if($errors){Session::put('request_errors',$errors);Response::redirect(Url::to('/certificate-request'));return;}
        try { Session::put('request_result',(new CertificateService())->createRequest($data));Session::put('last_certificate_request_at',time());Session::put('request_errors',[]); }
        catch(Throwable $e) { error_log('Certificate request submission failed: '.$e->getMessage());Session::put('request_result',null);Session::put('request_errors',['Your request could not be saved. Please try again.']); }
        Response::redirect(Url::to('/certificate-request'));
    }
    public function track(Request$r):string
    {
        $token=trim((string)$r->input('token',''));$result=$token!==''?(new CertificateService())->track($token):null;
        return View::render('public/request-status',['title'=>'Request status','token'=>$token,'result'=>$result],'layouts/guest');
    }
    private function csrf(Request$r,string$layout='app'):bool{if(Csrf::verify($r->input('_token')))return true;Response::html(View::render('errors/419',['title'=>'Request expired'],'layouts/'.$layout),419);return false;}
}
