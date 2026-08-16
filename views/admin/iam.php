<?php

use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>Organizations and employment</h1>
<p class="lede">Manage departments, positions, individual employment profiles, and designated organization administrators. Roles and permissions remain independently controlled.</p></section>
<?php if ($success): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<div class="grid">
<section class="card"><h2>Add department</h2><form method="post" action="<?= Url::to('/admin/iam') ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="type" value="department">
<div class="field"><label>Organization<select name="institution_id" required><option value="">Select</option><?php foreach($institutions as $i): ?><option value="<?= $i['id'] ?>"><?= View::escape($i['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Department code<input name="code" maxlength="40" pattern="[A-Z0-9-]{2,40}" required></label></div>
<div class="field"><label>Name<input name="name" maxlength="150" required></label></div>
<div class="field"><label>Parent department<select name="parent_department_id"><option value="">None</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>"><?= View::escape($d['institution'].' — '.$d['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Description<textarea name="description" maxlength="255"></textarea></label></div><button class="button">Add department</button></form></section>

<section class="card"><h2>Add position</h2><form method="post" action="<?= Url::to('/admin/iam') ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="type" value="position">
<div class="field"><label>Organization<select name="institution_id" required><option value="">Select</option><?php foreach($institutions as $i): ?><option value="<?= $i['id'] ?>"><?= View::escape($i['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Department<select name="department_id"><option value="">Organization-wide</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>"><?= View::escape($d['institution'].' — '.$d['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Position code<input name="code" maxlength="40" pattern="[A-Z0-9-]{2,40}" required></label></div>
<div class="field"><label>Title<input name="title" maxlength="150" required></label></div>
<div class="field"><label>Description<textarea name="description" maxlength="255"></textarea></label></div><button class="button">Add position</button></form></section>
</div>

<section class="card table-card"><h2>Assign or update employment</h2><form method="post" action="<?= Url::to('/admin/iam') ?>" class="form-grid">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="type" value="employment">
<div class="field"><label>User<select name="user_id" required><option value="">Select</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>"><?= View::escape($u['first_name'].' '.$u['last_name'].' ('.$u['username'].')') ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Organization<select name="institution_id" required><option value="">Select</option><?php foreach($institutions as $i): ?><option value="<?= $i['id'] ?>"><?= View::escape($i['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Department<select name="department_id"><option value="">None</option><?php foreach($departments as $d): ?><option value="<?= $d['id'] ?>"><?= View::escape($d['institution'].' — '.$d['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Position<select name="position_id"><option value="">None</option><?php foreach($positions as $p): ?><option value="<?= $p['id'] ?>"><?= View::escape($p['institution'].' — '.$p['title']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Employee number<input name="employee_number" maxlength="80" required></label></div>
<div class="field"><label>Employment status<select name="employment_status" required><option>ACTIVE</option><option>SUSPENDED</option><option>ON_LEAVE</option><option>TERMINATED</option></select></label></div>
<div class="field"><label>Start date<input type="date" name="employment_started_on"></label></div><div class="field"><label>End date<input type="date" name="employment_ended_on"></label></div>
<div class="field"><label>Supervisor<select name="supervisor_user_id"><option value="">None</option><?php foreach($users as $u): ?><option value="<?= $u['id'] ?>"><?= View::escape($u['first_name'].' '.$u['last_name']) ?></option><?php endforeach; ?></select></label></div>
<button class="button">Save employment</button></form></section>

<section class="card table-card"><h2>Designate organization administrator</h2><form method="post" action="<?= Url::to('/admin/iam') ?>" class="search-form">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="type" value="administrator">
<div class="field"><label>Organization<select name="institution_id" required><option value="">Select</option><?php foreach($institutions as $i): ?><option value="<?= $i['id'] ?>"><?= View::escape($i['name']) ?></option><?php endforeach; ?></select></label></div>
<div class="field"><label>Actively employed user<select name="user_id" required><option value="">Select</option><?php foreach($employment as $e): if($e['employment_status']!=='ACTIVE')continue; ?><option value="<?= $e['user_id'] ?>"><?= View::escape($e['institution'].' — '.$e['first_name'].' '.$e['last_name']) ?></option><?php endforeach; ?></select></label></div><button class="button">Assign administrator</button></form></section>

<section class="card table-card"><h2>Employment directory</h2><div class="table-scroll" tabindex="0"><table><thead><tr><th>Employee</th><th>Organization</th><th>Department</th><th>Position</th><th>Number</th><th>Status</th></tr></thead><tbody>
<?php foreach($employment as $e): ?><tr><td><?= View::escape($e['first_name'].' '.$e['last_name']) ?><br><small><?= View::escape($e['username']) ?></small></td><td><?= View::escape($e['institution']) ?></td><td><?= View::escape($e['department']??'—') ?></td><td><?= View::escape($e['position_title']??'—') ?></td><td><?= View::escape($e['employee_number']) ?></td><td><span class="badge <?= $e['employment_status']==='ACTIVE'?'badge--ok':'badge--warn' ?>"><?= View::escape($e['employment_status']) ?></span></td></tr><?php endforeach; ?>
</tbody></table></div></section>

<section class="card table-card"><h2>Organization administrators</h2><div class="table-scroll" tabindex="0"><table><thead><tr><th>Organization</th><th>Administrator</th><th>Assigned</th></tr></thead><tbody>
<?php foreach($administrators as $a): ?><tr><td><?= View::escape($a['institution']) ?></td><td><?= View::escape($a['first_name'].' '.$a['last_name'].' ('.$a['username'].')') ?></td><td><?= View::escape($a['assigned_at']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
