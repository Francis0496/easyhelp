<?php

declare(strict_types=1);

use EasyHelp\Core\Config;
use EasyHelp\Core\ErrorHandler;
use EasyHelp\Core\Session;
use EasyHelp\Core\SecurityConfigGuard;

if (!defined('EASYHELP_ROOT')) {
    define('EASYHELP_ROOT', __DIR__);
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'EasyHelp\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = EASYHELP_ROOT . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

$configuration = require EASYHELP_ROOT . '/config/app.php';
$localConfigurationFile = EASYHELP_ROOT . '/config/local.php';

if (is_file($localConfigurationFile)) {
    $localConfiguration = require $localConfigurationFile;

    if (!is_array($localConfiguration)) {
        throw new RuntimeException('Local configuration must return an array.');
    }

    $configuration = array_replace_recursive($configuration, $localConfiguration);
}

Config::load($configuration);

date_default_timezone_set((string) Config::get('app.timezone', 'Africa/Freetown'));

ErrorHandler::register(
    (bool) Config::get('app.debug', false),
    (string) Config::get('paths.logs')
);

SecurityConfigGuard::validate();

if (PHP_SAPI !== 'cli' || defined('EASYHELP_START_SESSION')) {
    Session::start();
}

return Config::all();

