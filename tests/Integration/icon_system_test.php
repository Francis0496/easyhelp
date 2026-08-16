<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/bootstrap.php';

use EasyHelp\Helpers\Icon;

$root=dirname(__DIR__,2);$pass=0;$fail=0;
$test=function(string$n,callable$f)use(&$pass,&$fail){try{$f();$pass++;echo"[PASS] {$n}\n";}catch(Throwable$e){$fail++;echo"[FAIL] {$n}: {$e->getMessage()}\n";}};
$assert=function(bool$v,string$m='Assertion failed'){if(!$v)throw new RuntimeException($m);};
$nav=file_get_contents($root.'/views/components/navigation.php');$dashboard=file_get_contents($root.'/views/auth/dashboard.php');$cert=file_get_contents($root.'/views/registrar/certificates/index.php');$css=file_get_contents($root.'/public/assets/css/premium.css');
$test('Known icon renders allowlisted SVG',fn()=>$assert(str_contains(Icon::render('dashboard'),'<svg')&&str_contains(Icon::render('dashboard'),'<rect')));
$test('Unknown icon falls back safely',fn()=>$assert(str_contains(Icon::render('<script>'),'ui-icon')&&!str_contains(Icon::render('<script>'),'<script>')));
$test('Icon class names are sanitized',fn()=>$assert(!str_contains(Icon::render('bell','x" onclick="bad'),'onclick')));
$test('Decorative icons are hidden from assistive technology',fn()=>$assert(str_contains(Icon::render('bell'),'aria-hidden="true"')&&str_contains(Icon::render('bell'),'focusable="false"')));
$test('Sidebar uses meaningful icon names instead of letter codes',function()use($nav,$assert){foreach(['dashboard','bell','birth','death','citizens','certificate','shield-check','chart','edit','settings','building','api']as$i)$assert(str_contains($nav,"'{$i}'"),'Missing '.$i);$assert(!str_contains($nav,"'OV'")&&!str_contains($nav,"'CE'"));});
$test('Public service sidebar links use icons',fn()=>$assert(str_contains($nav,"Icon::render('verify')")&&str_contains($nav,"Icon::render('request')")&&str_contains($nav,"Icon::render('track')")));
$test('Menu close and signout controls use icons',fn()=>$assert(str_contains($nav,"Icon::render('menu')")&&str_contains($nav,"Icon::render('close')")&&str_contains($nav,"Icon::render('logout')")));
$test('Dashboard capabilities and actions use icons',fn()=>$assert(str_contains($dashboard,'Icon::render($icon)')&&str_contains($dashboard,"Icon::render('bell'")&&str_contains($dashboard,"Icon::render('chart'")));
$test('Certificate state and action use certificate icon',fn()=>$assert(substr_count($cert,"Icon::render('certificate'")>=2));
$test('Icon styles cover sidebar buttons links and mobile',fn()=>$assert(str_contains($css,'.ui-icon{')&&str_contains($css,'.sidebar-icon .ui-icon')&&str_contains($css,'.button__icon')&&str_contains($css,'@media(max-width:700px)')));
echo"\n{$pass} passed, {$fail} failed.\n";exit($fail===0?0:1);