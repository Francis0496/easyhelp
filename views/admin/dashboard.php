<?php use EasyHelp\Core\Url; use EasyHelp\Core\View; ?>
<section class="hero"><div class="eyebrow">System administration</div><h1>Administration</h1><p class="lede">Manage access control, organizations, and reference data.</p></section>
<div class="grid admin-cards">
<?php foreach(['users'=>'Users','institutions'=>'Institutions','districts'=>'Districts','health_facilities'=>'Health facilities','roles'=>'Roles','audit_logs'=>'Audit events'] as $key=>$label): ?>
<section class="card"><h2><?= View::escape($label) ?></h2><p class="metric"><?= (int)$counts[$key] ?></p></section>
<?php endforeach; ?>
</div>
<nav class="admin-actions"><a class="button" href="<?= Url::to('/admin/users') ?>">Manage users</a><a class="button" href="<?= Url::to('/admin/roles') ?>">Roles and permissions</a><a class="button" href="<?= Url::to('/admin/references') ?>">Institutions and locations</a><a class="button" href="<?= Url::to('/admin/iam') ?>">Organizational IAM</a></nav>

