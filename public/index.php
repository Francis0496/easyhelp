<?php

declare(strict_types=1);

use EasyHelp\Core\Request;
use EasyHelp\Core\Router;
use EasyHelp\Core\SecurityHeaders;

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/config/constants.php';

SecurityHeaders::apply();

$router = new Router();

$registerWebRoutes = require dirname(__DIR__) . '/routes/web.php';
$registerApiRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerWebRoutes($router);
$registerApiRoutes($router);

$router->dispatch(Request::capture());

