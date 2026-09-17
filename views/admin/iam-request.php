<?php
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
$r = $request;
$data = json_decode($r['request_data'] ?? '{}', true) ?: [];
$badge = match($r['status']) { 'PENDING'=>'badge--warn','APPROVED'=>'badge--ok','REJECTED'=>'badge--error',default=>'badge--muted' };
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>IAM Request #<?= View::escape((string) $r['id']) ?></h1></section>
<?php if ($success): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<section class="card"><h2>Request details</h2>
<dl class="detail-list">
<dt>Type</dt><dd><?= View::escape($r['request_type']) ?></dd>
<dt>Institution</dt><dd><?= View::escape($r['institution_name']) ?></dd>
<dt>Status</dt><dd><span class="badge <?= $badge ?>"><?= View::escape($r['status']) ?></span></dd>
<dt>Requester</dt><dd><?= View::escape($r['requester_first'] . ' ' . $r['requester_last']) ?> (<?= View::escape($r['requester_username']) ?>)</dd>
<?php if ($r['target_username']): ?>
<dt>Target user</dt><dd><?= View::escape($r['target_first'] . ' ' . $r['target_last']) ?> (<?= View::escape($r['target_username']) ?>)</dd>
<?php endif; ?>
<dt>Justification</dt><dd><?= View::escape($r['justification']) ?></dd>
<dt>Submitted</dt><dd><?= View::escape($r['created_at']) ?></dd>
</dl>

<?php if ($data): ?>
<h3>Requested changes</h3>
<dl class="detail-list">
<?php foreach ($data as $key => $value): ?>
<dt><?= View::escape(ucfirst(str_replace('_', ' ', $key))) ?></dt>
<dd><?= View::escape(is_string($value) ? $value : (string) $value) ?></dd>
<?php endforeach; ?>
</dl>
<?php endif; ?>

<?php if ($r['reviewed_at']): ?>
<h3>Decision</h3>
<dl class="detail-list">
<dt>Reviewer</dt><dd><?= View::escape($r['reviewer_first'] . ' ' . $r['reviewer_last']) ?> (<?= View::escape($r['reviewer_username'] ?? '') ?>)</dd>
<dt>Review notes</dt><dd><?= View::escape($r['review_notes'] ?? '—') ?></dd>
<dt>Reviewed</dt><dd><?= View::escape($r['reviewed_at']) ?></dd>
<?php if ($r['executed_at']): ?><dt>Executed</dt><dd><?= View::escape($r['executed_at']) ?></dd><?php endif; ?>
</dl>
<?php endif; ?>
</section>

<?php if ($can_cancel): ?>
<section class="card"><h2>Cancel request</h2>
<form method="post" action="<?= Url::to('/admin/iam/requests/' . $r['id']) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<input type="hidden" name="action" value="cancel">
<input type="hidden" name="expected_status" value="PENDING">
<p>This will cancel your pending request. It cannot be undone.</p>
<button class="button button--danger" onclick="return confirm('Cancel this request?')">Cancel request</button>
</form></section>
<?php endif; ?>

<?php if ($can_review): ?>
<section class="card"><h2>Review decision</h2>
<div class="field"><label>Review notes <textarea form="approve-form" name="review_notes" minlength="5" maxlength="1000" rows="3" required placeholder="Decision rationale (5–1,000 characters)."></textarea></label></div>
<div class="grid">
<form id="approve-form" method="post" action="<?= Url::to('/admin/iam/requests/' . $r['id']) ?>">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<input type="hidden" name="action" value="approve">
<input type="hidden" name="expected_status" value="PENDING">
<button class="button" onclick="return confirm('Approve and execute this request?')">Approve and execute</button>
</form>
<form method="post" action="<?= Url::to('/admin/iam/requests/' . $r['id']) ?>">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<input type="hidden" name="action" value="reject">
<input type="hidden" name="expected_status" value="PENDING">
<input type="hidden" name="review_notes" value="">
<button class="button button--danger" onclick="this.form.review_notes.value=document.querySelector('[name=review_notes]').value;return confirm('Reject this request?')">Reject</button>
</form>
</div>
</section>
<?php endif; ?>

<?php if (!empty($history)): ?>
<section class="card table-card"><h2>Audit history</h2><div class="table-scroll" tabindex="0"><table><thead><tr><th>Event</th><th>Summary</th><th>User</th><th>Date</th></tr></thead><tbody>
<?php foreach ($history as $h): ?>
<tr><td><?= View::escape($h['event_type']) ?></td><td><?= View::escape($h['summary']) ?></td><td><?= View::escape($h['username'] ?? '—') ?></td><td><?= View::escape($h['occurred_at']) ?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<?php endif; ?>

<p><a href="<?= Url::to('/admin/iam/requests') ?>">← Back to requests</a></p>
