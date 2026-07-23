<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;

use EasyHelp\Core\Database;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

final class ProfileController
{
    public function show(): string
    {
        $statement=Database::connection()->prepare(
            'SELECT u.username,u.email,u.first_name,u.last_name,u.status,u.last_login_at,i.name institution
             FROM users u LEFT JOIN institutions i ON i.id=u.institution_id WHERE u.id=:id'
        );
        $statement->execute(['id'=>AuthService::user()['user_id']]);
        return View::render('auth/profile',['title'=>'My profile','profile'=>$statement->fetch()],'layouts/app');
    }
}

