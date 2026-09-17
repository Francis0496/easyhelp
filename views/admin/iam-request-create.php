<?php
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>Submit IAM request</h1>
<p class="lede">Request account creation, modification, suspension, reactivation, or termination. Central NCRA staff will review and approve or reject.</p></section>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<section class="card"><h2>New request</h2>
<form method="post" action="<?= Url::to('/admin/iam/requests') ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">

<div class="field"><label>Request type <select name="request_type" required>
<option value="">Select type</option>
<option value="CREATE">Create new account</option>
<option value="MODIFY">Modify employment details</option>
<option value="SUSPEND">Suspend account</option>
<option value="REACTIVATE">Reactivate account</option>
<option value="TERMINATE">Terminate employment</option>
</select></label></div>

<div class="field"><label>Institution <select name="institution_id" required>
<option value="">Select</option>
<?php foreach ($institutions as $i): ?><option value="<?= $i['id'] ?>"><?= View::escape($i['name']) ?></option><?php endforeach; ?>
</select></label></div>

<fieldset><legend>Target user (for modify, suspend, reactivate, or terminate)</legend>
<div class="field"><label>User ID <input type="number" name="target_user_id" min="1" placeholder="Enter the user ID"></label>
<small>Leave empty for new account creation requests.</small></div>
</fieldset>

<fieldset><legend>Account details (for creation or modification)</legend>
<div class="grid">
<div class="field"><label>First name <input name="first_name" maxlength="100"></label></div>
<div class="field"><label>Last name <input name="last_name" maxlength="100"></label></div>
<div class="field"><label>Username <input name="username" maxlength="80"></label></div>
<div class="field"><label>Email <input type="email" name="email" maxlength="254"></label></div>
<div class="field"><label>Phone <input name="phone" maxlength="30"></label></div>
<div class="field"><label>Temporary password <input type="password" name="temporary_password" minlength="12" maxlength="128" placeholder="Min 12 characters"></label></div>
<div class="field"><label>Role <select name="role_id"><option value="">Select</option>
<?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"><?= View::escape($r['display_name']) ?></option><?php endforeach; ?>
</select></label></div>
</div>
</fieldset>

<fieldset><legend>Employment details</legend>
<div class="grid">
<div class="field"><label>Employee number <input name="employee_number" maxlength="80" pattern="[A-Za-z0-9._-]{2,80}"></label></div>
<div class="field"><label>Department ID <input type="number" name="department_id" min="1"></label></div>
<div class="field"><label>Position ID <input type="number" name="position_id" min="1"></label></div>
<div class="field"><label>Supervisor user ID <input type="number" name="supervisor_user_id" min="1"></label></div>
<div class="field"><label>Employment start date <input type="date" name="employment_started_on"></label></div>
</div>
</fieldset>

<div class="field"><label>Justification <textarea name="justification" minlength="10" maxlength="1000" rows="4" required placeholder="Explain the business reason for this request (10–1,000 characters)."></textarea></label></div>

<button class="button">Submit request</button>
</form></section>

<p><a href="<?= Url::to('/admin/iam/requests') ?>">← Back to requests</a></p>
