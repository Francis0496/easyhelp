<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use EasyHelp\Core\Config;
use EasyHelp\Core\Request;
use EasyHelp\Core\Router;
use EasyHelp\Core\View;

$passed = 0;
$failed = 0;

$test = static function (string $name, callable $callback) use (&$passed, &$failed): void {
    try {
        $callback();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $exception) {
        $failed++;
        echo "[FAIL] {$name}: {$exception->getMessage()}\n";
    }
};

$assert = static function (bool $condition, string $message = 'Assertion failed.'): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$test('Configuration loads expected application name', static function () use ($assert): void {
    $assert(Config::get('app.name') === 'EasyHelp');
});

$test('Security defaults require HttpOnly and SameSite cookies', static function () use ($assert): void {
    $assert(Config::get('security.cookie_httponly') === true);
    $assert(Config::get('security.cookie_samesite') === 'Lax');
});

$test('Required PHP extensions are loaded', static function () use ($assert): void {
    foreach (['pdo_mysql', 'openssl', 'mbstring', 'fileinfo'] as $extension) {
        $assert(extension_loaded($extension), "Missing extension: {$extension}");
    }
});

$test('View escaping prevents HTML injection', static function () use ($assert): void {
    $escaped = View::escape('<script>alert("x")</script>');
    $assert(!str_contains($escaped, '<script>'));
    $assert(str_contains($escaped, '&lt;script&gt;'));
});

$test('Router dispatches a registered GET route', static function () use ($assert): void {
    $router = new Router();
    $router->get('/test', static fn (): string => 'route-ok');
    ob_start();
    $router->dispatch(new Request('GET', '/test'));
    $output = (string) ob_get_clean();
    $assert($output === 'route-ok');
});

$test('Router returns a safe 404 response', static function () use ($assert): void {
    $router = new Router();
    ob_start();
    $router->dispatch(new Request('GET', '/missing'));
    $output = (string) ob_get_clean();
    $assert(str_contains($output, 'Page not found'));
    $assert(http_response_code() === 404);
});

$test('Tracked configuration contains no non-empty database password', static function () use ($assert): void {
    $assert(Config::get('database.password') === '');
});

echo "\n{$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);

