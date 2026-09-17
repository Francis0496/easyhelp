<?php
use EasyHelp\Core\{Url, View};
use EasyHelp\Helpers\Icon;
?>
<section class="hero"><div class="eyebrow">Public service operations</div><h1>Certificate requests</h1><p class="lede">Review applicants, confirm entitlement, and track safe collection.</p></section>
<?php if ($error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endif; ?>
<section class="card">
    <form method="get" action="<?= View::escape(Url::to('/certificate-requests')) ?>" class="search-form">
        <div class="field"><label for="request-status-filter">Request status</label><select id="request-status-filter" name="status"><option value="">All statuses</option>
            <?php foreach ($statuses as $option): ?><option value="<?= View::escape($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= View::escape(str_replace('_', ' ', $option)) ?></option><?php endforeach; ?>
        </select></div><button class="button" type="submit"><?= Icon::render('search', 'button__icon') ?> Filter requests</button>
    </form>
</section>
<section class="card table-card"><h2><?= (int) $total ?> requests</h2><div class="table-scroll"><table>
    <thead><tr><th>Request</th><th>Type</th><th>Applicant</th><th>Subject</th><th>Status</th><th>Submitted</th></tr></thead>
    <tbody><?php if (!$requests): ?><tr><td colspan="6"><div class="empty-state">No requests match this filter.</div></td></tr><?php endif; ?>
    <?php foreach ($requests as $row): ?><tr>
        <td><a href="<?= View::escape(Url::to('/certificate-requests/' . $row['id'])) ?>"><?= View::escape($row['request_number']) ?></a></td>
        <td><?= View::escape($row['certificate_type']) ?></td><td><?= View::escape($row['requester_name']) ?></td><td><?= View::escape($row['subject_name'] ?: 'Legacy request — confirm during review') ?></td>
        <td><span class="badge"><?= View::escape(str_replace('_', ' ', $row['status'])) ?></span></td><td><?= View::escape($row['created_at']) ?></td>
    </tr><?php endforeach; ?></tbody>
</table></div>
<nav class="form-actions" aria-label="Request pages">
    <?php if ($page > 1): ?><a class="button button--secondary" href="<?= View::escape(Url::to('/certificate-requests?' . http_build_query(['status' => $status, 'page' => $page - 1]))) ?>">Previous</a><?php endif; ?>
    <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
    <?php if ($page < $pages): ?><a class="button button--secondary" href="<?= View::escape(Url::to('/certificate-requests?' . http_build_query(['status' => $status, 'page' => $page + 1]))) ?>">Next</a><?php endif; ?>
</nav></section>
