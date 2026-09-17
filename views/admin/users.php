<?php use EasyHelp\Core\Url; use EasyHelp\Core\View; ?>
<section class="hero"><div class="eyebrow">Administration</div><h1>User accounts</h1></section>
<?php if (!empty($success)): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach($errors as $error): ?><div class="alert alert--error"><?= View::escape($error) ?></div><?php endforeach; ?>
<section class="card"><h2>Create user</h2><form method="post" action="<?= Url::to('/admin/users') ?>" class="form-grid">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<?php foreach(['username'=>'Username','email'=>'Email','first_name'=>'First name','last_name'=>'Last name','phone'=>'Phone'] as $name=>$label): ?><div class="field"><label for="<?= $name ?>"><?= $label ?></label><input id="<?= $name ?>" name="<?= $name ?>" <?= $name==='email'?'type="email"':'' ?> required></div><?php endforeach; ?>
<div class="field"><label for="password">Temporary password</label><input id="password" name="password" type="password" minlength="12" required></div>
<div class="field"><label for="role_id">Role</label><select id="role_id" name="role_id" required><option value="">Select</option><?php foreach($roles as $role): ?><option value="<?= $role['id'] ?>"><?= View::escape($role['display_name']) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="institution_id">Institution</label><select id="institution_id" name="institution_id"><option value="">None</option><?php foreach($institutions as $item): ?><option value="<?= $item['id'] ?>"><?= View::escape($item['name']) ?></option><?php endforeach; ?></select></div>
<button class="button" type="submit">Create account</button></form></section>
<section class="card table-card"><form method="get" class="search-form"><label for="q">Search users</label><input id="q" name="q" value="<?= View::escape($search) ?>"><button class="button" type="submit">Search</button></form>
<div class="table-scroll"><table><thead><tr><th>User</th><th>Role</th><th>Institution</th><th>MFA</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($users as $user): ?><tr><td><strong><?= View::escape($user['first_name'].' '.$user['last_name']) ?></strong><br><small><?= View::escape($user['username'].' · '.$user['email']) ?></small></td><td><?= View::escape($user['roles']??'None') ?></td><td><?= View::escape($user['institution']??'None') ?></td><td><?php if (!empty($user['has_mfa'])): ?><span class="badge badge--ok">Configured</span><?php else: ?><span class="badge badge--muted">None</span><?php endif; ?></td><td><span class="badge <?= $user['status']==='ACTIVE'?'badge--ok':'badge--warn' ?>"><?= View::escape($user['status']) ?></span></td><td>
<div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
<form method="post" action="<?= Url::to('/admin/users/status') ?>"><input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="user_id" value="<?= $user['id'] ?>"><input type="hidden" name="status" value="<?= $user['status']==='ACTIVE'?'SUSPENDED':'ACTIVE' ?>"><button class="link-button" type="submit"><?= $user['status']==='ACTIVE'?'Suspend':'Activate' ?></button></form>
<?php if (!empty($user['has_mfa'])): ?>
<form method="post" action="<?= Url::to('/admin/users/mfa-reset') ?>" onsubmit="return confirm('Reset MFA for <?= View::escape($user['username']) ?>? This clears their enrolled authenticator and recovery codes.');"><input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="user_id" value="<?= $user['id'] ?>"><button class="link-button button--text-danger" type="submit">Reset MFA</button></form>
<?php endif; ?>
</div>
</td></tr><?php endforeach; ?></tbody></table></div></section>
