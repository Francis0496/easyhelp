<?php
declare(strict_types=1);
namespace EasyHelp\Core;

final class SecurityConfigGuard
{
    public static function validate():void
    {
        if(Config::get('app.environment')!=='production')return;
        $problems=[];
        if(Config::get('app.debug'))$problems[]='debug must be disabled';
        if(!Config::get('security.cookie_secure'))$problems[]='secure cookies must be enabled';
        if(!str_starts_with((string)Config::get('app.url'),'https://'))$problems[]='application URL must use HTTPS';
        foreach(['audit_hash_key','certificate_token_key']as$key){$value=(string)Config::get('security.'.$key);if(strlen($value)<32||str_starts_with($value,'change-this-'))$problems[]=$key.' must be replaced';}
        if((string)Config::get('database.username')==='root')$problems[]='a least-privilege database account is required';
        if($problems)throw new \RuntimeException('Unsafe production configuration: '.implode('; ',$problems).'.');
    }
}
