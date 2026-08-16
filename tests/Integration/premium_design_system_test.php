<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$test = static function (string $name, callable $callback) use (&$passed, &$failed): void {
    try { $callback(); $passed++; echo "[PASS] {$name}\n"; }
    catch (Throwable $exception) { $failed++; echo "[FAIL] {$name}: {$exception->getMessage()}\n"; }
};
$assert = static function (bool $condition, string $message = 'Assertion failed.'): void { if (!$condition) throw new RuntimeException($message); };
$css = file_get_contents($root . '/public/assets/css/premium.css');
$app = file_get_contents($root . '/views/layouts/app.php');
$guest = file_get_contents($root . '/views/layouts/guest.php');
$nav = file_get_contents($root . '/views/components/navigation.php');
$js = file_get_contents($root . '/public/assets/js/app.js');

$test('Premium design foundation is loaded by both layouts', fn () => $assert(str_contains($app, 'premium.css') && str_contains($guest, 'premium.css')));
$test('Design tokens cover brand surfaces and elevation', fn () => $assert(str_contains($css, '--eh-green-950') && str_contains($css, '--eh-gold') && str_contains($css, '--eh-shadow-lg')));
$test('Responsive foundation covers tablet mobile and compact screens', fn () => $assert(str_contains($css, '@media(max-width:900px)') && str_contains($css, '@media(max-width:700px)') && str_contains($css, '@media(max-width:420px)')));
$test('Motion preferences remain respected', fn () => $assert(str_contains($css, 'prefers-reduced-motion')));
$test('Forms provide visible keyboard focus treatment', fn () => $assert(str_contains($css, 'box-shadow:0 0 0 4px') && str_contains($css, ':focus')));
$test('Tables have readable headers rows and responsive regions', fn () => $assert(str_contains($css, 'tbody tr:hover') && str_contains($js, 'Scrollable data table')));
$test('Navigation exposes signed-in account identity', fn () => $assert(str_contains($nav, 'workspace-user') && str_contains($nav, 'display_name')));
$test('Navigation identifies the most specific current destination', fn () => $assert(str_contains($js, 'navCandidates') && str_contains($js, 'sort((a, b) => b.path.length')));
$test('Premium components cover buttons cards alerts and badges', fn () => $assert(str_contains($css, '.button{') && str_contains($css, '.card,') && str_contains($css, '.alert') && str_contains($css, '.badge')));
$test('Print presentation remains supported', fn () => $assert(str_contains($css, '@media print')));

echo "\n{$passed} passed, {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);