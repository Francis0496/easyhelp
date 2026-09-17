<?php

declare(strict_types=1);

use EasyHelp\Core\Config;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

$pageTitle = isset($title) ? $title . ' | ' . Config::get('app.name') : Config::get('app.name');
$assetBase = rtrim((string) Config::get('app.base_path'), '/');
$assetVersion = (string) filemtime(dirname(__DIR__, 2) . '/public/assets/css/app.css');
$isStaffNav = AuthService::user() !== null;
$bodyClass = $isStaffNav ? 'app-body app-body--workspace app-body--public' : 'app-body app-body--public';
$footerClass = $isStaffNav ? 'site-footer workspace-footer' : 'site-footer';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="EasyHelp civil registration management system">
    <title><?= View::escape($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= View::escape($assetBase) ?>/public/assets/images/easyhelp-logo.png">
    <link rel="stylesheet" href="<?= View::escape($assetBase) ?>/public/assets/css/app.css?v=<?= View::escape($assetVersion) ?>">
    <link rel="stylesheet" href="<?= View::escape($assetBase) ?>/public/assets/css/premium.css?v=<?= (string) filemtime(dirname(__DIR__, 2) . '/public/assets/css/premium.css') ?>">
</head>
<body class="<?= View::escape($bodyClass) ?>">
    <?php require dirname(__DIR__) . '/components/navigation.php'; ?>
    <main class="shell" id="main-content" tabindex="-1"><?= $content ?></main>
    <footer class="<?= View::escape($footerClass) ?>">
        <div class="shell site-footer__inner"><span><strong>EasyHelp</strong> — civil registration management system.</span><span>Secure access. Privacy-aware civil registration.</span></div>
    </footer>
    <script src="<?= View::escape($assetBase) ?>/public/assets/js/app.js?v=<?= (string) filemtime(dirname(__DIR__, 2) . '/public/assets/js/app.js') ?>" defer></script>
</body>
</html>
