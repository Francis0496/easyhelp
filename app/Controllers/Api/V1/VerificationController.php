<?php
declare(strict_types=1);
namespace EasyHelp\Controllers\Api\V1;
use EasyHelp\Core\{Config,Database,Request,Response};
use EasyHelp\Services\{ApiAuthService,ApiVerificationService};
use Throwable;

final class VerificationController
{
    public function handle(Request$request,string$type,string$scope):void
    {
        $started=microtime(true);$requestId=$this->uuid();$auth=new ApiAuthService();$context=$auth->authenticate($request->header('Authorization'));
        if(!$context){$this->finish($request,$requestId,null,401,'UNAUTHENTICATED',$started,['error'=>['code'=>'UNAUTHENTICATED','message'=>'A valid bearer token is required.']]);return;}
        if(!in_array($scope,$context['scopes'],true)){$this->finish($request,$requestId,$context,403,'FORBIDDEN',$started,['error'=>['code'=>'FORBIDDEN','message'=>'The API client lacks the required scope.']]);return;}
        if($auth->isRateLimited($context)){$this->finish($request,$requestId,$context,429,'RATE_LIMITED',$started,['error'=>['code'=>'RATE_LIMITED','message'=>'The client rate limit has been exceeded.']]);return;}
        if(!str_starts_with(strtolower($request->header('Content-Type')),'application/json')){$this->finish($request,$requestId,$context,415,'UNSUPPORTED_MEDIA_TYPE',$started,['error'=>['code'=>'UNSUPPORTED_MEDIA_TYPE','message'=>'Content-Type must be application/json.']]);return;}
        $data=$request->json();if($data===null){$this->finish($request,$requestId,$context,400,'INVALID_JSON',$started,['error'=>['code'=>'INVALID_JSON','message'=>'Request body must contain valid JSON.']]);return;}
        try{$result=(new ApiVerificationService())->verify($type,$data);$auth->touch($context);$this->finish($request,$requestId,$context,200,'SUCCESS',$started,['data'=>$result]);}
        catch(\InvalidArgumentException$e){$this->finish($request,$requestId,$context,422,'VALIDATION_FAILED',$started,['error'=>['code'=>'VALIDATION_FAILED','message'=>$e->getMessage()]]);}
        catch(Throwable){$this->finish($request,$requestId,$context,500,'ERROR',$started,['error'=>['code'=>'INTERNAL_ERROR','message'=>'The request could not be completed.']]);}
    }
    private function finish(Request$request,string$id,?array$context,int$status,string$outcome,float$started,array$payload):void
    {
        $body=$request->rawBody();$key=(string)Config::get('security.audit_hash_key','local-development-key');$pdo=Database::connection();
        $pdo->prepare('INSERT INTO api_access_logs(api_client_id,api_token_id,request_id,http_method,endpoint,request_ip_hash,request_body_hash,response_status,outcome,duration_ms)
            VALUES(:client,:token,:request,:method,:endpoint,:ip,:body,:status,:outcome,:duration)')
            ->execute(['client'=>$context['api_client_id']??null,'token'=>$context['token_id']??null,'request'=>$id,'method'=>$request->method(),'endpoint'=>$request->path(),
                'ip'=>hash_hmac('sha256',$request->ipAddress(),$key),'body'=>$body===''?null:hash_hmac('sha256',$body,$key),'status'=>$status,'outcome'=>$outcome,'duration'=>(int)((microtime(true)-$started)*1000)]);
        $pdo->prepare('INSERT INTO audit_logs(event_type,entity_type,entity_identifier,action,outcome,summary,request_id)VALUES("API_REQUEST","api_clients",:client,"verify",:outcome,:summary,:request)')
            ->execute(['client'=>isset($context['api_client_id'])?(string)$context['api_client_id']:null,'outcome'=>$status<400?'SUCCESS':($status===403?'DENIED':'FAILURE'),'summary'=>'Versioned API verification request processed.','request'=>$id]);
        $payload=['request_id'=>$id]+$payload;Response::json($payload,$status);
    }
    private function uuid():string
    {
        $b=random_bytes(16);$b[6]=chr((ord($b[6])&0x0f)|0x40);$b[8]=chr((ord($b[8])&0x3f)|0x80);$h=bin2hex($b);
        return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);
    }
}
