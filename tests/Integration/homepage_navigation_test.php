<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;
$test = function (string $name, callable $callback) use (&$pass, &$fail): void {
    try {
        $callback();
        $pass++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $exception) {
        $fail++;
        echo "[FAIL] {$name}: {$exception->getMessage()}\n";
    }
};
$assert = static function (bool $value, string $message = 'Homepage assertion failed'): void {
    if (!$value) {
        throw new RuntimeException($message);
    }
};

$home = file_get_contents($root . '/views/public/home.php');
$navigation = file_get_contents($root . '/views/components/navigation.php');
$css = file_get_contents($root . '/public/assets/css/app.css');
$routes = file_get_contents($root . '/routes/web.php');

$test('Root route uses dedicated homepage', function () use ($routes, $assert): void {
    $assert(str_contains($routes, "new HomeController()"));
    $assert(str_contains($routes, "\$router->get('/',[\$home,'index'])"));
    $assert(str_contains($routes, "\$router->get('/health',[\$health,'index'])"));
});
$test('Homepage presents all platform modules', function () use ($home, $assert): void {
    foreach (['Birth registration', 'Death registration', 'Citizen registry', 'Certificates', 'Agency & API verification', 'Reports & governance'] as $module) {
        $assert(str_contains($home, $module), 'Missing ' . $module);
    }
});
$test('Public service routes are prominent', function () use ($home, $assert): void {
    foreach (["Url::to('/verify')", "Url::to('/certificate-request')", "Url::to('/request-status')"] as $route) {
        $assert(str_contains($home, $route), 'Missing ' . $route);
    }
});
$test('Homepage hero image is available and accessible', function () use ($root, $home, $assert): void {
    $assert(is_file($root . '/public/assets/images/homepage-service-hero.png'));
    $assert(str_contains($home, 'homepage-service-hero.png'));
    $assert(str_contains($home, 'receives help from a civil-registration officer'));
});
$test('Capability cards use the shared icon system', function () use ($home, $assert): void {
    $assert(str_contains($home, 'Icon::render'));
    $assert(!str_contains($home, 'strtoupper(substr($key'));
    foreach (['birth', 'death', 'certificate'] as $icon) {
        $assert(str_contains($home, "'{$icon}'"), 'Missing mapped icon ' . $icon);
    }
});
$test('Shared navigation is installed in both layouts', function () use ($root, $assert): void {
    foreach (['views/layouts/guest.php', 'views/layouts/app.php'] as $layout) {
        $text = file_get_contents($root . '/' . $layout);
        $assert(str_contains($text, '/components/navigation.php'), 'Navigation missing from ' . $layout);
        $assert(str_contains($text, 'id="main-content"'), 'Main landmark missing from ' . $layout);
    }
});
$test('Navigation includes a keyboard skip link', function () use ($root, $navigation, $assert): void {
    $assert(str_contains($navigation, 'class="skip-link"'));
    $assert(str_contains($navigation, 'easyhelp-logo.png'), 'Brand logo asset is not referenced');
    $assert(is_file($root . '/public/assets/images/easyhelp-logo.png'), 'Brand logo asset is missing');
    $assert(str_contains($navigation, 'href="#main-content"'));
});
$test('Protected navigation is permission aware', function () use ($navigation, $assert): void {
    foreach (['births.view', 'deaths.view', 'citizens.view', 'certificates.issue', 'agencies.verify', 'reports.view', 'users.view'] as $permission) {
        $assert(str_contains($navigation, $permission), 'Missing permission ' . $permission);
    }
});
$test('Public and staff destinations are always reachable', function () use ($navigation, $assert): void {
    foreach (['Verify certificate', 'Request certificate', 'Track request', 'Staff sign in'] as $label) {
        $assert(str_contains($navigation, $label), 'Missing navigation label ' . $label);
    }
});
$test('Responsive breakpoints cover tablet and small mobile', function () use ($css, $assert): void {
    foreach (['@media(max-width:900px)', '@media(max-width:700px)', '@media(max-width:420px)'] as $breakpoint) {
        $assert(str_contains($css, $breakpoint), 'Missing ' . $breakpoint);
    }
});
$test('Small-screen navigation uses progressive disclosure', function () use ($navigation, $css, $assert): void {
    $assert(str_contains($navigation, '<details class="nav-disclosure" open>'));
    $assert(str_contains($navigation, '<summary>Menu'));
    $assert(str_contains($css, '.nav-disclosure[open] .nav-links'));
});
$test('Responsive safeguards cover forms tables and reduced motion', function () use ($css, $assert): void {
    foreach (['.table-scroll{-webkit-overflow-scrolling:touch}', 'min-height:44px', '@media(prefers-reduced-motion:reduce)', 'overflow-x:clip'] as $rule) {
        $assert(str_contains($css, $rule), 'Missing responsive safeguard ' . $rule);
    }
});

echo "\n{$pass} passed, {$fail} failed.\n";
exit($fail === 0 ? 0 : 1);
