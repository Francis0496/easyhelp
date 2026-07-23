<?php

declare(strict_types=1);

namespace EasyHelp\Controllers;

use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

final class HomeController
{
    public function index(): string
    {
        return View::render('public/home', [
            'title' => 'Civil registration services',
            'authUser' => AuthService::user(),
        ], 'layouts/guest');
    }
}
