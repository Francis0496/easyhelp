<?php

declare(strict_types=1);
$root=dirname(__DIR__,2);$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$nav=file_get_contents($root.'/views/components/navigation.php');$app=file_get_contents($root.'/views/layouts/app.php');$css=file_get_contents($root.'/public/assets/css/premium.css');$js=file_get_contents($root.'/public/assets/js/app.js');$dashboard=file_get_contents($root.'/views/auth/dashboard.php');$cert=file_get_contents($root.'/views/registrar/certificates/index.php');
$test('Authenticated layout activates workspace mode',fn()=>$assert(str_contains($app,'app-body--workspace')));
$test('Staff navigation uses a semantic sidebar',fn()=>$assert(str_contains($nav,'workspace-sidebar')&&str_contains($nav,'Staff workspace navigation')));
$test('Sidebar groups civil registry services and governance',fn()=>$assert(str_contains($nav,"'Civil registry'")&&str_contains($nav,"'Services and evidence'")&&str_contains($nav,"'Governance'")));
$test('Sidebar destinations remain permission aware',function()use($nav,$assert){foreach(['births.view','deaths.view','citizens.view','certificates.issue','agencies.verify','reports.view','users.view','api.manage']as$p)$assert(str_contains($nav,$p),'Missing '.$p);});
$test('Public navigation remains available to signed-out visitors',fn()=>$assert(str_contains($nav,'nav-disclosure')&&str_contains($nav,'Staff sign in')));
$test('Mobile drawer has toggle close overlay and Escape behavior',fn()=>$assert(str_contains($nav,'data-sidebar-toggle')&&str_contains($nav,'data-sidebar-overlay')&&str_contains($js,"event.key === 'Escape'")&&str_contains($js,"aria-expanded")));
$test('Sidebar layout has desktop mobile and print rules',fn()=>$assert(str_contains($css,'.workspace-sidebar')&&str_contains($css,'translateX(-105%)')&&str_contains($css,'@media print')));
$test('Dashboard translates permissions into capabilities',fn()=>$assert(str_contains($dashboard,'Your capabilities')&&str_contains($dashboard,'These descriptions translate your security permissions')));
$test('Technical permissions are secondary disclosure',fn()=>$assert(str_contains($dashboard,'details class="access-summary"')&&str_contains($dashboard,'View technical permission details')));
$test('Certificate page explains empty eligibility',fn()=>$assert(str_contains($cert,'No registration is currently eligible')&&str_contains($cert,'must first reach <strong>Approved</strong>')));
$test('Certificate issue controls disable when no records qualify',fn()=>$assert(str_contains($cert, '$eligibleCount === 0')&&str_contains($cert,'No eligible registrations available')));
$test('Certificate tables provide meaningful empty states',fn()=>$assert(str_contains($cert,'No certificates have been issued yet')&&str_contains($cert,'No public certificate requests are waiting')));
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);