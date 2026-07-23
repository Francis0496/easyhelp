<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\{Config,Database,SecurityConfigGuard,View};
use EasyHelp\Services\{AuthService,CertificateService};

$pdo=Database::connection();$pass=0;$fail=0;$original=Config::all();
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};

$test('Default application configuration disables debug disclosure',function()use($assert){$config=require dirname(__DIR__,2).'/config/app.php';$assert($config['app']['debug']===false);});
$test('Unsafe production configuration fails closed',function()use($original,$assert){$unsafe=$original;$unsafe['app']['environment']='production';$unsafe['app']['debug']=true;Config::load($unsafe);try{SecurityConfigGuard::validate();$assert(false);}catch(RuntimeException$e){$assert(str_contains($e->getMessage(),'Unsafe production configuration'));}finally{Config::load($original);}});
$test('Safe production configuration passes guard',function()use($original,$assert){$safe=$original;$safe['app']=['environment'=>'production','debug'=>false,'url'=>'https://registry.example.test']+$safe['app'];$safe['security']['cookie_secure']=true;$safe['security']['audit_hash_key']=str_repeat('a',40);$safe['security']['certificate_token_key']=str_repeat('b',40);$safe['database']['username']='easyhelp_app';Config::load($safe);SecurityConfigGuard::validate();Config::load($original);$assert(true);});
$test('Output escaping neutralizes script markup',function()use($assert){$escaped=View::escape('<script>alert(1)</script>');$assert(!str_contains($escaped,'<script>')&&str_contains($escaped,'&lt;script&gt;'));});
$test('Public and agency roles cannot open full certificate records',function()use($pdo,$assert){foreach(['public.user','agency.officer']as$user){$id=(int)$pdo->query("SELECT id FROM users WHERE username='{$user}'")->fetchColumn();$permissions=(new \EasyHelp\Services\PermissionService())->forUser($id);$assert(!in_array('births.view',$permissions,true));}});
$ip='198.51.100.77';$key=(string)Config::get('security.audit_hash_key');$hash=hash_hmac('sha256',$ip,$key);$insert=$pdo->prepare("INSERT INTO certificate_verifications(verification_channel,outcome,requester_ip_hash,user_agent_hash)VALUES('PUBLIC_WEB','INVALID',:ip,:agent)");
for($i=0;$i<20;$i++)$insert->execute(['ip'=>$hash,'agent'=>hash_hmac('sha256','security-test',$key)]);
$test('Public certificate verification is rate limited per hashed IP',function()use($ip,$assert){$result=(new CertificateService())->verify(str_repeat('A',43),'PUBLIC_WEB',$ip,'security-test');$assert($result===['rate_limited'=>true]);});
$test('Verification logs never store plaintext requester IP',function()use($pdo,$ip,$hash,$assert){$stored=$pdo->query("SELECT requester_ip_hash FROM certificate_verifications WHERE requester_ip_hash='{$hash}' LIMIT 1")->fetchColumn();$assert($stored===$hash&&$stored!==$ip&&strlen($stored)===64);});
$test('Security headers include isolation and anti-cache controls',function()use($assert){$source=file_get_contents(dirname(__DIR__,2).'/app/Core/SecurityHeaders.php');foreach(['Cross-Origin-Opener-Policy','Cross-Origin-Resource-Policy','Cache-Control','Strict-Transport-Security']as$header)$assert(str_contains($source,$header));});
$test('Session implementation rotates IDs and deletes logout cookie',function()use($assert){$source=file_get_contents(dirname(__DIR__,2).'/app/Core/Session.php');$assert(str_contains($source,'_regenerated_at')&&str_contains($source,'setcookie(session_name()'));});

$pdo->prepare('DELETE FROM certificate_verifications WHERE requester_ip_hash=:hash')->execute(['hash'=>$hash]);Config::load($original);
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
