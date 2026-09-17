<?php
declare(strict_types=1);
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="auth-shell"><div class="auth-panel">
<div class="eyebrow">Account recovery</div><h1>Reset your password</h1>
<p class="lede">Enter your registered username or email address to receive password reset instructions.</p>

<?php if (!empty($success)): ?>
<div class="notice" role="status"><?= View::escape($success) ?></div>
<?php endif; ?>

<?php if (!empty($dev_token)): ?>
<div class="notice"><strong>Demonstration notice:</strong> In this local environment without external email services, you can complete your reset immediately using the generated token: <br><a href="<?= View::escape(Url::to('/reset-password?token=' . urlencode($dev_token))) ?>" class="button button--secondary" style="margin-top: 0.5rem; display: inline-block;">Continue password reset</a></div>
<?php endif; ?>

<?php if (!empty($error)): ?>
<div class="alert alert--error" role="alert"><?= View::escape($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= View::escape(Url::to('/forgot-password')) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label for="identifier">Username or email</label><input id="identifier" name="identifier" maxlength="254" autocomplete="username" required placeholder="Enter username or email address"></div>
<button class="button" type="submit">Generate reset link</button>
</form>

<p style="margin-top: 1.5rem; text-align: center;"><a href="<?= View::escape(Url::to('/login')) ?>">← Return to sign in</a></p>
</div></section>
