<?php
declare(strict_types=1);
use EasyHelp\Core\View;
?>
<section class="hero"><div class="eyebrow">Account</div><h1>My profile</h1>
<p class="lede">Account identity and assignment information is read-only in this phase.</p></section>
<section class="card profile-card"><dl class="status-list">
<div class="status-row"><dt>Name</dt><dd><?= View::escape($profile['first_name'].' '.$profile['last_name']) ?></dd></div>
<div class="status-row"><dt>Username</dt><dd><?= View::escape($profile['username']) ?></dd></div>
<div class="status-row"><dt>Email</dt><dd><?= View::escape($profile['email']) ?></dd></div>
<div class="status-row"><dt>Institution</dt><dd><?= View::escape($profile['institution'] ?? 'Not assigned') ?></dd></div>
<div class="status-row"><dt>Status</dt><dd><?= View::escape($profile['status']) ?></dd></div>
</dl></section>
