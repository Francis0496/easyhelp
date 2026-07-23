<?php
declare(strict_types=1);
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Authenticated workspace</div>
<h1>Welcome, <?= View::escape($authUser['display_name']) ?></h1>
<p class="lede">Access is determined by permissions and assigned operational scope.</p><div class="admin-actions"><a class="button" href="<?= View::escape(Url::to('/notifications')) ?>">View notifications (<?= (int)$unread ?> unread)</a><?php if(in_array('births.correct',$authUser['permissions'],true)): ?><a class="button" href="<?= View::escape(Url::to('/corrections')) ?>">Correction requests</a><?php endif; ?></div></section>
<?php if ($metrics): ?>
<section class="card"><h2>Operational totals</h2><div class="metric-grid">
<?php foreach (['births'=>'Births','deaths'=>'Deaths','certificates'=>'Certificates','verifications'=>'Verifications','late_births'=>'Late births'] as $key=>$label): ?>
<div><div class="eyebrow"><?= View::escape($label) ?></div><p class="metric"><?= (int)$metrics[$key] ?></p></div><?php endforeach; ?>
</div><a href="<?= View::escape(Url::to('/reports')) ?>">Open detailed reports</a></section>
<?php endif; ?>
<div class="grid"><section class="card"><h2>Granted permissions</h2><ul class="permission-list">
<?php foreach ($authUser['permissions'] as $permission): ?><li><?= View::escape($permission) ?></li><?php endforeach; ?>
</ul></section><section class="card"><h2>Assigned scope</h2><dl class="status-list">
<div class="status-row"><dt>Districts</dt><dd><?= count($authUser['scopes']['districts']) ?></dd></div>
<div class="status-row"><dt>Facilities</dt><dd><?= count($authUser['scopes']['health_facilities']) ?></dd></div>
<div class="status-row"><dt>Agencies</dt><dd><?= count($authUser['scopes']['government_agencies']) ?></dd></div>
</dl></section></div>
<?php if (in_array('agencies.verify', $authUser['permissions'], true)): ?>
<div class="admin-actions"><a class="button" href="<?= View::escape(Url::to('/agency')) ?>">Open agency verification portal</a></div>
<?php endif; ?>
<?php if (in_array('api.manage', $authUser['permissions'], true)): ?>
<div class="admin-actions"><a class="button" href="<?= View::escape(Url::to('/admin/api-clients')) ?>">Manage API clients</a></div>
<?php endif; ?>
<form method="post" action="<?= View::escape(Url::to('/logout')) ?>" class="logout-form">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><button class="button" type="submit">Sign out</button></form>

