<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
?>
<section class="hero"><div class="eyebrow">Restricted interoperability</div>
<h1>Government agency verification</h1>
<p class="lede">Verify a certificate for an authorized public-service purpose. Results are intentionally limited and every request is audited.</p></section>

<?php foreach ($errors as $error): ?><p class="alert--error"><?= View::escape($error) ?></p><?php endforeach; ?>
<?php if (!$agencies): ?><p class="notice">Your account has no active government-agency assignment. Contact an administrator.</p><?php else: ?>
<div class="grid"><section class="card"><h2>Submit verification request</h2>
<form class="form-stack" method="post" action="<?= View::escape(Url::to('/agency/verify')) ?>">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<label class="field">Assigned agency<select name="government_agency_id" required>
<?php foreach ($agencies as $agency): ?><option value="<?= (int)$agency['id'] ?>"><?= View::escape($agency['name'].' ('.$agency['code'].')') ?></option><?php endforeach; ?>
</select></label>
<label class="field">Certificate number<input name="certificate_number" required maxlength="32" placeholder="BCERT-2026-ABC1234567"></label>
<label class="field">Agency request reference (optional)<input name="request_reference" maxlength="100"></label>
<label class="field">Verification purpose<textarea name="purpose" required minlength="10" maxlength="255" rows="3"></textarea></label>
<button class="button" type="submit">Verify certificate</button></form></section>
<section class="card"><h2>Restricted result</h2>
<?php if (!$result): ?><p>No verification has been submitted in this session.</p>
<?php elseif ($result['outcome']==='NOT_FOUND'): ?><p class="notice">No matching certificate was found.</p>
<?php else: ?><dl class="status-list">
<div class="status-row"><dt>Outcome</dt><dd><span class="badge <?= $result['outcome']==='VALID'?'badge--ok':'badge--warn' ?>"><?= View::escape($result['outcome']) ?></span></dd></div>
<div class="status-row"><dt>Certificate</dt><dd><?= View::escape($result['certificate_number']) ?></dd></div>
<div class="status-row"><dt>Type</dt><dd><?= View::escape($result['certificate_type']) ?></dd></div>
<div class="status-row"><dt>Limited holder</dt><dd><?= View::escape($result['limited_name']) ?></dd></div>
<div class="status-row"><dt>Registration date</dt><dd><?= View::escape($result['registration_date']) ?></dd></div>
<div class="status-row"><dt>Issue date</dt><dd><?= View::escape($result['issue_date']) ?></dd></div>
</dl><?php endif; ?></section></div>
<?php endif; ?>

<section class="card table-card"><h2>Verification history</h2><div class="table-scroll"><table>
<thead><tr><th>Date</th><th>Agency</th><th>Officer</th><th>Reference</th><th>Certificate</th><th>Purpose</th><th>Outcome</th></tr></thead>
<tbody><?php if (!$history): ?><tr><td colspan="7">No agency verification history.</td></tr><?php endif; ?>
<?php foreach ($history as $row): ?><tr>
<td><?= View::escape($row['verified_at']) ?></td><td><?= View::escape($row['agency_name']) ?></td>
<td><?= View::escape($row['username']) ?></td><td><?= View::escape($row['request_reference']?:'—') ?></td>
<td><?= View::escape($row['certificate_number']?:'Not found') ?></td><td><?= View::escape($row['purpose']) ?></td>
<td><span class="badge <?= $row['outcome']==='VALID'?'badge--ok':'badge--warn' ?>"><?= View::escape($row['outcome']) ?></span></td>
</tr><?php endforeach; ?></tbody></table></div></section>
