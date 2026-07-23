<?php

declare(strict_types=1);

use EasyHelp\Core\Csrf;
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Services\AuthService;

$navUser = AuthService::user();
$can = static fn (string $permission): bool => AuthService::can($permission);
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<header class="site-header">
    <div class="shell site-header__top">
        <a class="brand" href="<?= View::escape(Url::to('/')) ?>" aria-label="EasyHelp homepage">
            <span class="brand__mark" aria-hidden="true">EH</span>
            <span>
                <span class="brand__title">EasyHelp</span>
                <span class="brand__subtitle">Civil Registration Management Information System</span>
            </span>
        </a>
        <span class="prototype-label">Academic prototype</span>
    </div>
    <nav class="primary-nav" aria-label="Primary navigation">
        <div class="shell">
            <details class="nav-disclosure" open>
                <summary>Menu <span aria-hidden="true">☰</span></summary>
                <div class="nav-links">
                    <a href="<?= View::escape(Url::to('/')) ?>">Home</a>
                    <a href="<?= View::escape(Url::to('/verify')) ?>">Verify certificate</a>
                    <a href="<?= View::escape(Url::to('/certificate-request')) ?>">Request certificate</a>
                    <a href="<?= View::escape(Url::to('/request-status')) ?>">Track request</a>
                    <?php if ($navUser): ?>
                        <a href="<?= View::escape(Url::to('/dashboard')) ?>">Dashboard</a>
                        <?php if ($can('births.view')): ?><a href="<?= View::escape(Url::to('/births')) ?>">Births</a><?php endif; ?>
                        <?php if ($can('deaths.view')): ?><a href="<?= View::escape(Url::to('/deaths')) ?>">Deaths</a><?php endif; ?>
                        <?php if ($can('citizens.view')): ?><a href="<?= View::escape(Url::to('/citizens')) ?>">Citizens</a><?php endif; ?>
                        <?php if ($can('certificates.issue')): ?><a href="<?= View::escape(Url::to('/certificates')) ?>">Certificates</a><?php endif; ?>
                        <?php if ($can('agencies.verify')): ?><a href="<?= View::escape(Url::to('/agency')) ?>">Agency portal</a><?php endif; ?>
                        <?php if ($can('reports.view')): ?><a href="<?= View::escape(Url::to('/reports')) ?>">Reports</a><?php endif; ?>
                        <?php if ($can('births.correct')): ?><a href="<?= View::escape(Url::to('/corrections')) ?>">Corrections</a><?php endif; ?>
                        <a href="<?= View::escape(Url::to('/notifications')) ?>">Notifications</a>
                        <?php if ($can('users.view')): ?><a href="<?= View::escape(Url::to('/admin')) ?>">Administration</a><?php endif; ?>
                        <a href="<?= View::escape(Url::to('/profile')) ?>">Profile</a>
                        <form method="post" action="<?= View::escape(Url::to('/logout')) ?>">
                            <input type="hidden" name="_token" value="<?= View::escape(Csrf::token()) ?>">
                            <button class="nav-signout" type="submit">Sign out</button>
                        </form>
                    <?php else: ?>
                        <a class="nav-login" href="<?= View::escape(Url::to('/login')) ?>">Staff sign in</a>
                    <?php endif; ?>
                </div>
            </details>
        </div>
    </nav>
</header>
