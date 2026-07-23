<?php

declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\Config;
use EasyHelp\Core\Database;
use EasyHelp\Core\Response;
use EasyHelp\Core\View;

final class HealthController
{
    public function index(): string
    {
        $database = Database::health();

        return View::render('public/health', [
            'title' => 'System health',
            'appName' => Config::get('app.name'),
            'environment' => Config::get('app.environment'),
            'phpVersion' => PHP_VERSION,
            'database' => $database,
            'extensions' => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'openssl' => extension_loaded('openssl'),
                'mbstring' => extension_loaded('mbstring'),
                'fileinfo' => extension_loaded('fileinfo'),
            ],
        ], 'layouts/guest');
    }

    public function json(): void
    {
        $database = Database::health();
        $ready = $database['connected'];

        Response::json([
            'status' => $ready ? 'ready' : 'degraded',
            'application' => Config::get('app.name'),
            'phase' => 'foundation',
            'php' => PHP_VERSION,
            'database' => [
                'connected' => $database['connected'],
                'message' => $database['message'],
                'server_version' => $database['server_version'],
            ],
        ], $ready ? 200 : 503);
    }
}

