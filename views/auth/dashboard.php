<?php

declare(strict_types=1);

use EasyHelp\Core\Url;
use EasyHelp\Core\View;
use EasyHelp\Helpers\Icon;

$permissions = $authUser['permissions'];
$has = static fn (string $permission): bool => in_array($permission, $permissions, true);
$capabilities = [];
if ($has('births.create') || $has('births.review') || $has('births.approve')) $capabilities[] = ['birth','Birth registration','Create, review or approve birth records according to your assigned role.'];
if ($has('deaths.create') || $has('deaths.review') || $has('deaths.approve')) $capabilities[] = ['death','Death registration','Create, review or approve death records according to your assigned role.'];
if ($has('citizens.view')) $capabilities[] = ['citizens','Citizen records',$has('citizens.manage') ? 'Search, link and maintain authorized citizen profiles.' : 'Search authorized citizen profiles.'];
if ($has('certificates.issue')) $capabilities[] = ['certificate','Certificate services','Issue and manage certificates for eligible approved registrations.'];
if ($has('agencies.verify')) $capabilities[] = ['shield-check','Agency verification','Perform purpose-bound, privacy-limited verification.'];
if ($has('reports.view')) $capabilities[] = ['chart','Reports and analytics',$has('reports.export') ? 'View and export privacy-aware aggregate reports.' : 'View privacy-aware aggregate reports.'];
if ($has('users.view')) $capabilities[] = ['settings','Access administration','Manage authorized users, institutions and governance settings.'];
?>
<section class="hero dashboard-hero">
    <div class="eyebrow">Your secure workspace</div>
    <h1>Welcome, <?= View::escape($authUser['display_name']) ?></h1>
    <p class="lede">Your workspace shows only the services permitted for your account and organizational assignments.</p>
    <div class="admin-actions"><a class="button" href="<?= View::escape(Url::to('/notifications')) ?>"><?= Icon::render('bell', 'button__icon') ?>Notifications <span class="badge badge--ok"><?= (int) $unread ?> unread</span></a><?php if ($has('births.correct')): ?><a class="button button--secondary" href="<?= View::escape(Url::to('/corrections')) ?>"><?= Icon::render('edit', 'button__icon') ?>Review corrections</a><?php endif; ?></div>
</section>
<?php if ($metrics): ?>
<section class="card"><div class="section-heading"><div><div class="eyebrow">Current picture</div><h2>Operational overview</h2></div><a class="text-link" href="<?= View::escape(Url::to('/reports')) ?>"><?= Icon::render('chart', 'text-link__icon') ?>Open detailed reports →</a></div><div class="metric-grid">
<?php foreach (['births'=>'Births','deaths'=>'Deaths','certificates'=>'Certificates','verifications'=>'Verifications','late_births'=>'Late births'] as $key=>$label): ?>
<div><div class="eyebrow"><?= View::escape($label) ?></div><p class="metric"><?= (int) $metrics[$key] ?></p></div><?php endforeach; ?>
</div></section>
<?php endif; ?>
<div class="grid dashboard-access-grid">
<section class="card"><div class="eyebrow">What you can do</div><h2>Your capabilities</h2><p class="lede">These descriptions translate your security permissions into daily tasks.</p>
<ul class="capability-list"><?php foreach ($capabilities as [$icon,$label,$description]): ?><li class="capability-item"><span class="capability-item__icon"><?= Icon::render($icon) ?></span><span><strong><?= View::escape($label) ?></strong><small><?= View::escape($description) ?></small></span></li><?php endforeach; ?></ul>
<details class="access-summary"><summary>View technical permission details (<?= count($permissions) ?>)</summary><ul class="permission-list"><?php foreach ($permissions as $permission): ?><li><?= View::escape($permission) ?></li><?php endforeach; ?></ul></details>
</section>
<section class="card"><div class="eyebrow">Where access applies</div><h2>Assigned scope</h2><p class="lede">Permissions define what you can do. Assignments define where you can do it.</p><dl class="status-list">
<div class="status-row"><dt>District assignments</dt><dd><?= count($authUser['scopes']['districts']) ?: 'National or none' ?></dd></div>
<div class="status-row"><dt>Health facilities</dt><dd><?= count($authUser['scopes']['health_facilities']) ?: 'None' ?></dd></div>
<div class="status-row"><dt>Government agencies</dt><dd><?= count($authUser['scopes']['government_agencies']) ?: 'None' ?></dd></div>
<div class="status-row"><dt>Organizations</dt><dd><?= count($authUser['scopes']['organizations'] ?? []) ?: 'System-level or none' ?></dd></div>
</dl><a class="text-link" href="<?= View::escape(Url::to('/profile')) ?>"><?= Icon::render('user', 'text-link__icon') ?>Review account profile →</a></section>
</div>