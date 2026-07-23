<?php use EasyHelp\Core\Url; use EasyHelp\Core\View; $grantMap=[];foreach($grants as $g)$grantMap[$g['role_id']][$g['permission_id']]=true; ?>
<section class="hero"><div class="eyebrow">Administration</div><h1>Roles and permissions</h1><p class="lede">Permission changes take effect at the user's next login.</p></section>
<?php foreach($roles as $role): ?><section class="card role-card"><form method="post" action="<?= Url::to('/admin/roles/permissions') ?>">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="role_id" value="<?= $role['id'] ?>">
<h2><?= View::escape($role['display_name']) ?></h2><p><?= View::escape($role['description']) ?></p><div class="checkbox-grid">
<?php foreach($permissions as $permission): ?><label><input type="checkbox" name="permissions[]" value="<?= $permission['id'] ?>" <?= isset($grantMap[$role['id']][$permission['id']])?'checked':'' ?>> <span><?= View::escape($permission['name']) ?></span></label><?php endforeach; ?>
</div><button class="button" type="submit">Save permissions</button></form></section><?php endforeach; ?>

