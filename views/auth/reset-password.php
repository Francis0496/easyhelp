<?php
declare(strict_types=1);
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="auth-shell"><div class="auth-panel">
<div class="eyebrow">Account recovery</div><h1>Set new password</h1>

<?php if (!empty($error)): ?>
<div class="alert alert--error" role="alert"><?= View::escape($error) ?></div>
<?php endif; ?>

<?php if (empty($valid)): ?>
<p class="lede">The password reset link is invalid, expired, or has already been used.</p>
<p style="margin-top: 1rem;"><a href="<?= View::escape(Url::to('/forgot-password')) ?>" class="button">Request a new reset link</a></p>
<p style="margin-top: 1rem;"><a href="<?= View::escape(Url::to('/login')) ?>">Return to sign in</a></p>
<?php else: ?>
<p class="lede">Setting a new password for <strong><?= View::escape($user['first_name'] . ' ' . $user['last_name']) ?></strong> (<?= View::escape($user['username']) ?>).</p>

<form method="post" action="<?= View::escape(Url::to('/reset-password')) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<input type="hidden" name="token" value="<?= View::escape($token) ?>">

<div class="field"><label for="password">New password</label>
<input id="password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required placeholder="Minimum 12 characters">
<small>Must be at least 12 characters long.</small></div>

<div class="field"><label for="password_confirmation">Confirm new password</label>
<input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required placeholder="Re-type new password"></div>

<button class="button" type="submit">Update password</button>
</form>

<p style="margin-top: 1.5rem; text-align: center;"><a href="<?= View::escape(Url::to('/login')) ?>">Cancel and return to sign in</a></p>
<?php endif; ?>
</div></section>
