<?php
declare(strict_types=1);
use EasyHelp\Controllers\Api\V1\VerificationController;
use EasyHelp\Controllers\HealthController;
use EasyHelp\Core\Router;
return static function(Router $router):void{
 $router->get('/api/health',[new HealthController(),'json']);
 $controller=new VerificationController();
 $router->add('POST','/api/v1/verify/birth-existence',static fn($r)=>$controller->handle($r,'birth.exists','birth.exists'));
 $router->add('POST','/api/v1/verify/birth-age',static fn($r)=>$controller->handle($r,'birth.age','birth.age.verify'));
 $router->add('POST','/api/v1/verify/death-status',static fn($r)=>$controller->handle($r,'death.status','death.status.verify'));
 $router->add('POST','/api/v1/verify/birth-certificate',static fn($r)=>$controller->handle($r,'certificate.birth','certificate.birth.verify'));
 $router->add('POST','/api/v1/verify/death-certificate',static fn($r)=>$controller->handle($r,'certificate.death','certificate.death.verify'));
 $router->add('POST','/api/v1/verify/parent-child',static fn($r)=>$controller->handle($r,'relationship.parent_child','relationship.parent_child.verify'));
};