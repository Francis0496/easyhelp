<?php
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>Access reviews</h1>
<p class="lede">Periodic access-review campaigns to confirm, modify, or revoke staff access privileges.</p></section>
<?php if ($success): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<?php if ($can_create): ?>
<section class="card"><h2>Create review campaign</h2>
<form method="post" action="<?= Url::to('/admin/iam/reviews') ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label>Campaign name <input name="campaign_name" required minlength="5" maxlength="200" placeholder="e.g. Q3 2026 Civil Registry Review"></label></div>
<div class="grid">
<div class="field"><label>Institution <select name="institution_id" required>
<option value="">Select institution</option>
<?php foreach ($institutions as $inst): ?><option value="<?= $inst['id'] ?>"><?= View::escape($inst['name']) ?></option><?php endforeach; ?>
</select></label></div>
<div class="field"><label>Assigned reviewer <select name="reviewer_id" required>
<option value="">Select reviewer</option>
<?php foreach ($reviewers as $rev): ?><option value="<?= $rev['id'] ?>"><?= View::escape($rev['first_name'] . ' ' . $rev['last_name'] . ' (' . $rev['username'] . ')') ?></option><?php endforeach; ?>
</select></label></div>
<div class="field"><label>Due date <input type="date" name="due_date" required min="<?= date('Y-m-d') ?>"></label></div>
</div>
<button class="button">Create campaign</button>
</form></section>
<?php endif; ?>

<form method="get" class="search-form"><label>Filter by decision
<select name="decision" onchange="this.form.submit()">
<option value="">All decisions</option>
<?php foreach ($decisions as $d): ?><option value="<?= View::escape($d) ?>"<?= $decision === $d ? ' selected' : '' ?>><?= View::escape($d) ?></option><?php endforeach; ?>
</select></label></form>

<section class="card table-card"><h2>Review items (<?= View::escape((string) $total) ?>)</h2>
<?php if (empty($reviews)): ?><p>No access reviews found.</p>
<?php else: ?><div class="table-scroll" tabindex="0"><table><thead><tr><th>ID</th><th>Campaign</th><th>Staff member</th><th>Institution</th><th>Reviewer</th><th>Due date</th><th>Decision</th><th>Action</th></tr></thead><tbody>
<?php foreach ($reviews as $rev):
    $isOverdue = $rev['decision'] === 'PENDING' && $rev['due_date'] < date('Y-m-d');
    $badge = match($rev['decision']) {
        'CONFIRMED' => 'badge--ok',
        'REVOKE_REQUESTED' => 'badge--error',
        'MODIFY_REQUESTED' => 'badge--warn',
        default => 'badge--warn'
    };
?>
<tr>
<td><?= View::escape((string) $rev['id']) ?></td>
<td><?= View::escape($rev['campaign_name']) ?></td>
<td><?= View::escape($rev['subject_first'] . ' ' . $rev['subject_last']) ?><br><small><?= View::escape($rev['subject_username']) ?></small></td>
<td><?= View::escape($rev['institution_name']) ?></td>
<td><?= View::escape($rev['reviewer_first'] . ' ' . $rev['reviewer_last']) ?></td>
<td><?= View::escape($rev['due_date']) ?><?php if ($isOverdue): ?> <span class="badge badge--error">Overdue</span><?php endif; ?></td>
<td><span class="badge <?= $badge ?>"><?= View::escape($rev['decision']) ?></span></td>
<td><a href="<?= Url::to('/admin/iam/reviews/' . $rev['id']) ?>">Review</a></td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>

<?php if ($pages > 1): ?>
<div class="pagination">
<?php if ($page > 1): ?><a href="<?= Url::to('/admin/iam/reviews?page=' . ($page - 1) . '&decision=' . urlencode($decision)) ?>">Previous</a><?php endif; ?>
<span>Page <?= $page ?> of <?= $pages ?></span>
<?php if ($page < $pages): ?><a href="<?= Url::to('/admin/iam/reviews?page=' . ($page + 1) . '&decision=' . urlencode($decision)) ?>">Next</a><?php endif; ?>
</div>
<?php endif; ?>
