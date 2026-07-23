<?php
declare(strict_types=1);
namespace EasyHelp\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $path = (string) Config::get('paths.sessions');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_save_path($path);
        session_name((string) Config::get('security.session_name', 'easyhelp_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => rtrim((string) Config::get('app.base_path'), '/') . '/',
            'secure' => (bool) Config::get('security.cookie_secure', false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $now = time();
        $last = (int) ($_SESSION['_last_activity'] ?? $now);
        $lifetime = (int) Config::get('security.session_lifetime', 1800);
        if ($now - $last > $lifetime) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $regenerated = (int) ($_SESSION['_regenerated_at'] ?? 0);
        if ($regenerated === 0) {
            $_SESSION['_regenerated_at'] = $now;
        } elseif ($now - $regenerated > 900) {
            if (!headers_sent()) session_regenerate_id(true);
            $_SESSION['_regenerated_at'] = $now;
        }
        $_SESSION['_last_activity'] = $now;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function regenerate(): void
    {
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies') && !headers_sent()) {
                $parameters = session_get_cookie_params();
                setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$parameters['path'],'secure'=>$parameters['secure'],'httponly'=>$parameters['httponly'],'samesite'=>$parameters['samesite']??'Lax']);
            }
            session_destroy();
        }
    }
}

