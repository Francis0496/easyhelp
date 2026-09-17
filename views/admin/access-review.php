<?php
use EasyHelp\Core\Url;
use EasyHelp\Core\View;

$ar = $review;
$isOverdue = $ar['decision'] === 'PENDING' && $ar['due_date'] < date('Y-m-d');
$badge = match($ar['decision']) {
    'CONFIRMED' => 'badge--ok',
    'REVOKE_REQUESTED' => 'badge--error',
    'MODIFY_REQUESTED' => 'badge--warn',
    default => 'badge--warn'
};
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>Access Review #<?= View::escape((string) $ar['id']) ?></h1></section>
<?php if ($success): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<section class="card"><h2>Review details</h2>
<dl class="detail-list">
<dt>Campaign</dt><dd><?= View::escape($ar['campaign_name']) ?></dd>
<dt>Staff member</dt><dd><?= View::escape($ar['subject_first'] . ' ' . $ar['subject_last']) ?> (<?= View::escape($ar['subject_username']) ?>)</dd>
<dt>Institution</dt><dd><?= View::escape($ar['institution_name']) ?></dd>
<dt>Assigned reviewer</dt><dd><?= View::escape($ar['reviewer_first'] . ' ' . $ar['reviewer_last']) ?> (<?= View::escape($ar['reviewer_username']) ?>)</dd>
<dt>Due date</dt><dd><?= View::escape($ar['due_date']) ?><?php if ($isOverdue): ?> <span class="badge badge--error">Overdue</span><?php endif; ?></dd>
<dt>Decision status</dt><dd><span class="badge <?= $badge ?>"><?= View::escape($ar['decision']) ?></span></dd>
<dt>Current role</dt><dd><?= View::escape($ar['current_role'] ?? 'None assigned') ?></dd>
</dl>

<?php if (!empty($ar['current_permissions'])): ?>
<details class="permission-disclosure"><summary><strong>Recorded permissions snapshot</strong></summary>
<p class="permission-list"><?= View::escape($ar['current_permissions']) ?></p>
</details>
<?php endif; ?>

<?php if ($ar['decided_at']): ?>
<h3>Recorded decision</h3>
<dl class="detail-list">
<dt>Decision</dt><dd><span class="badge <?= $badge ?>"><?= View::escape($ar['decision']) ?></span></dd>
<dt>Notes</dt><dd><?= View::escape($ar['decision_notes'] ?? '—') ?></dd>
<dt>Decided at</dt><dd><?= View::escape($ar['decided_at']) ?></dd>
</dl>
<?php endif; ?>
</section>

<?php if ($can_decide): ?>
<section class="card"><h2>Record review decision</h2>
<form method="post" action="<?= Url::to('/admin/iam/reviews/' . $ar['id']) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label>Decision <select name="decision" required>
<option value="">Select decision</option>
<option value="CONFIRMED">Confirm existing access (appropriate and verified)</option>
<option value="MODIFY_REQUESTED">Modify access (privileges need adjustment)</option>
<option value="REVOKE_REQUESTED">Revoke access (staff member no longer requires this access)</option>
</select></label></div>
<div class="field"><label>Decision justification <textarea name="decision_notes" minlength="5" maxlength="1000" rows="3" required placeholder="Provide rationale for this decision (5–1,000 characters)."></textarea></label></div>
<button class="button">Record decision</button>
</form></section>
<?php endif; ?>

<p><a href="<?= Url::to('/admin/iam/reviews') ?>">← Back to access reviews</a></p>
