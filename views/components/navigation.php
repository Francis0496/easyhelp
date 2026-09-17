<?php

declare(strict_types=1);

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Helpers\Icon;
use EasyHelp\Services\AuthService;

$navUser = AuthService::user();
$can = static fn (string $permission): bool => AuthService::can($permission);
$canAccess = static function (?string $permission) use ($can, $navUser): bool {
    if ($permission === null) return true;
    if ($permission === 'iam.requests') {
        return $navUser ? \EasyHelp\Services\IamRequestService::canAccessGovernance((int) $navUser['user_id']) : false;
    }
    return $can($permission);
};
$initial = $navUser ? strtoupper(substr((string) $navUser['display_name'], 0, 1)) : '';
$workspaceSections = [
    'Overview' => [
        ['Dashboard', '/dashboard', null, 'dashboard'],
        ['Notifications', '/notifications', null, 'bell'],
    ],
    'Civil registry' => [
        ['Birth registrations', '/births', 'births.view', 'birth'],
        ['Death registrations', '/deaths', 'deaths.view', 'death'],
        ['Citizen records', '/citizens', 'citizens.view', 'citizens'],
    ],
    'Services and evidence' => [
        ['Certificates', '/certificates', 'certificates.issue', 'certificate'],
        ['Certificate requests', '/certificate-requests', 'requests.manage', 'request'],
        ['Agency verification', '/agency', 'agencies.verify', 'shield-check'],
        ['Reports and analytics', '/reports', 'reports.view', 'chart'],
        ['Correction requests', '/corrections', 'births.correct', 'edit'],
    ],
    'Governance' => [
        ['Administration', '/admin', 'users.view', 'settings'],
        ['Organization IAM', '/admin/iam', 'institutions.manage', 'building'],
        ['IAM requests', '/admin/iam/requests', 'iam.requests', 'request'],
        ['Access reviews', '/admin/iam/reviews', 'iam.requests', 'shield-check'],
        ['API clients', '/admin/api-clients', 'api.manage', 'api'],
    ],
];
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<?php if ($navUser): ?>
    <header class="workspace-topbar">
        <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="workspace-sidebar" aria-expanded="false"><?= Icon::render('menu') ?><span>Menu</span></button>
        <div class="workspace-topbar__context"><span>Secure workspace</span><strong><?= View::escape((string) ($title ?? 'EasyHelp')) ?></strong></div>
        <span class="prototype-label">Secure services</span>
    </header>
    <div class="sidebar-overlay" data-sidebar-overlay hidden></div>
    <aside class="workspace-sidebar" id="workspace-sidebar" aria-label="Staff workspace navigation">
        <div class="sidebar-brand">
            <a class="brand" href="<?= View::escape(Url::to('/dashboard')) ?>" aria-label="EasyHelp dashboard">
                <span class="brand__mark brand__mark--logo" aria-hidden="true"><img class="brand__logo" src="<?= View::escape(Url::to('/public/assets/images/easyhelp-logo.png')) ?>" alt=""></span>
                <span><span class="brand__title">EasyHelp</span><span class="brand__subtitle">Civil Registration MIS</span></span>
            </a>
            <button class="sidebar-close" type="button" data-sidebar-close aria-label="Close navigation"><?= Icon::render('close') ?></button>
        </div>
        <nav class="sidebar-nav nav-links" aria-label="Primary navigation">
            <?php foreach ($workspaceSections as $sectionLabel => $items): ?>
                <?php $visibleItems = array_filter($items, static fn (array $item): bool => $canAccess($item[2])); ?>
                <?php if ($visibleItems): ?>
                    <section class="sidebar-group">
                        <h2><?= View::escape($sectionLabel) ?></h2>
                        <?php foreach ($visibleItems as [$label, $path, $permission, $icon]): ?>
                            <a href="<?= View::escape(Url::to($path)) ?>"><span class="sidebar-icon"><?= Icon::render($icon) ?></span><span><?= View::escape($label) ?></span></a>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            <?php endforeach; ?>
            <section class="sidebar-group">
                <h2>Public services</h2>
                <a href="<?= View::escape(Url::to('/verify')) ?>"><span class="sidebar-icon"><?= Icon::render('verify') ?></span><span>Verify certificate</span></a>
                <a href="<?= View::escape(Url::to('/certificate-request')) ?>"><span class="sidebar-icon"><?= Icon::render('request') ?></span><span>Request certificate</span></a>
                <a href="<?= View::escape(Url::to('/request-status')) ?>"><span class="sidebar-icon"><?= Icon::render('track') ?></span><span>Track request</span></a>
            </section>
        </nav>
        <div class="sidebar-account">
            <a class="workspace-user" href="<?= View::escape(Url::to('/profile')) ?>" title="Open profile"><span class="workspace-user__avatar" aria-hidden="true"><?= View::escape($initial) ?></span><span><strong class="workspace-user__name"><?= View::escape($navUser['display_name']) ?></strong><small><?= View::escape($navUser['username']) ?></small></span></a>
            <form method="post" action="<?= View::escape(Url::to('/logout')) ?>">
                <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                <button class="sidebar-signout" type="submit"><?= Icon::render('logout') ?><span>Sign out securely</span></button>
            </form>
        </div>
    </aside>
<?php else: ?>
    <header class="site-header">
        <div class="shell site-header__top">
            <a class="brand" href="<?= View::escape(Url::to('/')) ?>" aria-label="EasyHelp homepage">
                <span class="brand__mark brand__mark--logo" aria-hidden="true"><img class="brand__logo" src="<?= View::escape(Url::to('/public/assets/images/easyhelp-logo.png')) ?>" alt=""></span>
                <span><span class="brand__title">EasyHelp</span><span class="brand__subtitle">Civil Registration Management Information System</span></span>
            </a>
            <span class="prototype-label">Secure services</span>
        </div>
        <nav class="primary-nav" aria-label="Primary navigation">
            <div class="shell"><details class="nav-disclosure" open><summary>Menu <span aria-hidden="true">☰</span></summary><div class="nav-links">
                <a href="<?= View::escape(Url::to('/')) ?>">Home</a>
                <a href="<?= View::escape(Url::to('/verify')) ?>">Verify certificate</a>
                <a href="<?= View::escape(Url::to('/certificate-request')) ?>">Request certificate</a>
                <a href="<?= View::escape(Url::to('/request-status')) ?>">Track request</a>
                <a class="nav-login" href="<?= View::escape(Url::to('/login')) ?>">Staff sign in</a>
            </div></details></div>
        </nav>
    </header>
<?php endif; ?>
