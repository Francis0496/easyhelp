<?php
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Identity and access management</div><h1>IAM account requests</h1>
<p class="lede">Organization administrators submit account-change requests for central NCRA review and approval.</p></section>
<?php if ($success): ?><div class="notice" role="status"><?= View::escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endforeach; ?>

<?php if (!$is_central): ?>
<div class="actions"><a href="<?= Url::to('/admin/iam/requests/create') ?>" class="button">Submit new request</a></div>
<?php endif; ?>

<form method="get" class="search-form"><label>Filter by status
<select name="status" onchange="this.form.submit()">
<option value="">All statuses</option>
<?php foreach ($statuses as $opt): ?><option value="<?= View::escape($opt) ?>"<?= $status === $opt ? ' selected' : '' ?>><?= View::escape($opt) ?></option><?php endforeach; ?>
</select></label></form>

<section class="card table-card"><h2>Requests (<?= View::escape((string) $total) ?>)</h2>
<?php if (empty($requests)): ?><p>No requests found.</p>
<?php else: ?><div class="table-scroll" tabindex="0"><table><thead><tr><th>ID</th><th>Type</th><th>Institution</th><th>Requester</th><th>Target</th><th>Status</th><th>Submitted</th><th></th></tr></thead><tbody>
<?php foreach ($requests as $r):
    $badge = match($r['status']) { 'PENDING'=>'badge--warn','APPROVED'=>'badge--ok','REJECTED'=>'badge--error',default=>'badge--muted' };
?>
<tr>
<td><?= View::escape((string) $r['id']) ?></td>
<td><?= View::escape($r['request_type']) ?></td>
<td><?= View::escape($r['institution_name']) ?></td>
<td><?= View::escape($r['requester_first'] . ' ' . $r['requester_last']) ?><br><small><?= View::escape($r['requester_username']) ?></small></td>
<td><?= $r['target_username'] ? View::escape($r['target_first'] . ' ' . $r['target_last']) . '<br><small>' . View::escape($r['target_username']) . '</small>' : '—' ?></td>
<td><span class="badge <?= $badge ?>"><?= View::escape($r['status']) ?></span></td>
<td><?= View::escape($r['created_at']) ?></td>
<td><a href="<?= Url::to('/admin/iam/requests/' . $r['id']) ?>">View</a></td>
</tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>

<?php if ($pages > 1): ?>
<div class="pagination">
<?php if ($page > 1): ?><a href="<?= Url::to('/admin/iam/requests?page=' . ($page - 1) . '&status=' . urlencode($status)) ?>">Previous</a><?php endif; ?>
<span>Page <?= $page ?> of <?= $pages ?></span>
<?php if ($page < $pages): ?><a href="<?= Url::to('/admin/iam/requests?page=' . ($page + 1) . '&status=' . urlencode($status)) ?>">Next</a><?php endif; ?>
</div>
<?php endif; ?>
