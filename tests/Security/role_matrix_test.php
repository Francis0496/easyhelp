<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use EasyHelp\Core\Database;
use EasyHelp\Services\PermissionService;
$pdo=Database::connection();$service=new PermissionService();$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Role matrix mismatch'){if(!$v)throw new RuntimeException($m);};
$matrix=[
 'super.admin'=>[['users.create','api.manage','reports.export','births.approve'],[]],
 'national.registrar'=>[['births.approve','deaths.approve','certificates.issue','reports.view'],['api.manage','users.create']],
 'district.registrar'=>[['births.create','deaths.review','citizens.view'],['births.approve','reports.view']],
 'facility.officer'=>[['births.create','deaths.submit'],['citizens.view','certificates.issue']],
 'agency.officer'=>[['agencies.verify','agencies.history'],['births.view','reports.view']],
 'statistics.officer'=>[['reports.view','reports.export'],['citizens.view','births.create']],
 'public.user'=>[['certificates.verify','requests.create'],['births.view','agencies.verify','reports.view']],
];
foreach($matrix as$username=>[$required,$forbidden])$test($username.' least-privilege matrix',function()use($pdo,$service,$username,$required,$forbidden,$assert){$id=(int)$pdo->query("SELECT id FROM users WHERE username=".$pdo->quote($username))->fetchColumn();$grants=$service->forUser($id);foreach($required as$p)$assert(in_array($p,$grants,true));foreach($forbidden as$p)$assert(!in_array($p,$grants,true));});
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);
