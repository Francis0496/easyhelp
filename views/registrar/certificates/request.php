<?php
use EasyHelp\Core\{Url, View};
use EasyHelp\Services\AuthService;
$labels = ['UNDER_REVIEW' => 'Start review', 'APPROVED' => 'Approve request', 'REJECTED' => 'Reject request',
    'READY' => 'Mark ready for collection', 'COLLECTED' => 'Confirm collection', 'CANCELLED' => 'Cancel request'];
?>
<section class="hero"><div class="eyebrow">Request review</div><h1><?= View::escape($request['request_number']) ?></h1><p class="lede">Verify identity and entitlement outside the application before approval or handover.</p><a class="text-link" href="<?= View::escape(Url::to('/certificate-requests')) ?>">Back to request queue</a></section>
<?php if ($feedback): ?><div class="alert <?= $feedback['success'] ? 'notice' : 'alert--error' ?>" role="status"><?= View::escape($feedback['message']) ?></div><?php endif; ?>
<section class="card"><div class="section-heading"><h2>Request details</h2><span class="badge"><?= View::escape(str_replace('_', ' ', $request['status'])) ?></span></div>
<dl class="detail-grid">
<?php foreach (['certificate_type'=>'Certificate type','requester_name'=>'Applicant','subject_name'=>'Subject name','requester_email'=>'Email','requester_phone'=>'Phone','relationship_to_subject'=>'Relationship','purpose'=>'Purpose','registration_reference'=>'Applicant-supplied reference','linked_registration'=>'Verified registration','certificate_number'=>'Fulfilment certificate','certificate_status'=>'Certificate status','created_at'=>'Submitted','reviewed_at'=>'Last reviewed','fulfilled_at'=>'Marked ready','collected_at'=>'Collected'] as $key=>$label): ?>
    <div><dt><?= View::escape($label) ?></dt><dd><?= View::escape($request[$key] ?: 'Not recorded') ?></dd></div>
<?php endforeach; ?>
</dl>
<?php if ($request['decision_notes']): ?><h3>Latest internal note</h3><p><?= View::escape($request['decision_notes']) ?></p><?php endif; ?>
<?php if ($request['certificate_id'] && AuthService::can('births.view')): ?><a class="button button--secondary" href="<?= View::escape(Url::to('/certificates/' . $request['certificate_id'])) ?>">Open certificate</a><?php endif; ?>
</section>
<?php if ($request['status'] === 'APPROVED'): ?><section class="notice"><h2>Prepare the certificate</h2><p>Issue a certificate for the verified registration in Certificates, or use its existing active certificate. Marking ready links that active certificate to this request; it does not issue another certificate.</p><?php if (AuthService::can('certificates.issue')): ?><a class="text-link" href="<?= View::escape(Url::to('/certificates')) ?>">Open certificate issuance</a><?php endif; ?></section><?php endif; ?>
<?php if ($request['status'] === 'READY' && $request['certificate_status'] !== 'ACTIVE'): ?><div class="alert alert--error" role="alert">Collection is blocked because the linked certificate is no longer active. Cancel this request and review a new application for a replacement.</div><?php endif; ?>
<?php if ($actions): ?>
<section class="card"><h2>Next action</h2><p>Internal notes are not displayed on the public tracking page. Do not record identity-document numbers or unnecessary personal details.</p>
<form method="post" action="<?= View::escape(Url::to('/certificate-requests/' . $request['id'])) ?>" class="form-grid">
    <input type="hidden" name="_token" value="<?= View::escape($csrf) ?>"><input type="hidden" name="expected_status" value="<?= View::escape($request['status']) ?>">
    <div class="field"><label for="next-status">Action</label><select id="next-status" name="status" required><option value="">Choose an action</option><?php foreach ($actions as $action): ?><option value="<?= View::escape($action) ?>"><?= View::escape($labels[$action]) ?></option><?php endforeach; ?></select></div>
    <?php if ($request['status'] === 'UNDER_REVIEW'): ?><div class="field"><label for="verified-registration">Verified registration number (required for approval)</label><input id="verified-registration" name="registration_number" maxlength="40" autocomplete="off" aria-describedby="registration-help"><small id="registration-help">Check the subject against the approved <?= View::escape(strtolower($request['certificate_type'])) ?> record. The applicant's reference is not proof of entitlement.</small></div><?php endif; ?>
    <div class="field field--wide"><label for="request-notes">Internal reason or review note</label><textarea id="request-notes" name="notes" minlength="5" maxlength="1000" required rows="4"></textarea></div>
    <?php if (in_array($request['status'], ['UNDER_REVIEW', 'READY'], true)): ?><div class="field field--wide"><label><input type="checkbox" name="identity_checked" value="1"> I have checked the applicant's identity and entitlement, and matched the subject to the registration (required for approval or collection).</label></div><?php endif; ?>
    <button class="button" type="submit">Confirm selected action</button>
</form></section>
<?php else: ?><section class="notice"><p>This request is closed. Its history is retained; it cannot be reopened or overwritten.</p></section><?php endif; ?>
<section class="card table-card"><h2>Request history</h2><div class="table-scroll"><table><thead><tr><th>Time</th><th>Actor</th><th>Event</th></tr></thead><tbody>
<?php foreach ($history as $event): ?><tr><td><?= View::escape($event['occurred_at']) ?></td><td><?= View::escape($event['username'] ?: 'Public applicant') ?></td><td><?= View::escape($event['summary']) ?></td></tr><?php endforeach; ?>
<?php if (!$history): ?><tr><td colspan="3">No recorded history for this legacy request.</td></tr><?php endif; ?>
</tbody></table></div></section>
