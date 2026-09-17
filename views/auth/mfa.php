<?php
declare(strict_types=1);
use EasyHelp\Core\{Url, View};
?>
<section class="auth-shell"><div class="auth-panel">
<div class="eyebrow">Two-factor authentication</div><h1>Verify your identity</h1>

<?php if (!empty($error)): ?>
<div class="alert alert--error" role="alert"><?= View::escape($error) ?></div>
<?php endif; ?>

<?php if (!empty($recovery_codes)): ?>
<div class="notice" role="status">
    <strong>Save your emergency recovery codes</strong>
    <p>Store these single-use recovery codes in a secure location. If you lose your phone or authenticator app, each code can be used once to access your account.</p>
    <div style="background: #f8fafc; padding: 0.75rem; border-radius: 4px; font-family: monospace; font-size: 0.95rem; margin: 0.5rem 0; display: grid; grid-template-columns: 1fr 1fr; gap: 0.25rem;">
        <?php foreach ($recovery_codes as $rc): ?>
            <div><code><?= View::escape($rc) ?></code></div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($secret)): ?>
<p class="lede">Add EasyHelp to your authenticator app (e.g. Google Authenticator) using this secret setup key:</p>
<p class="verification-url" style="text-align: center; margin: 1rem 0;"><code style="font-size: 1.1rem; letter-spacing: 0.05em; font-weight: 700;"><?= View::escape($secret) ?></code></p>
<p><small>Keep this setup key confidential. Once configured, enter the 6-digit code shown in your app below.</small></p>
<?php else: ?>
<p class="lede">Enter the six-digit code from your authenticator application.</p>
<?php endif; ?>

<form class="form-stack" method="post" action="<?= View::escape(Url::to('/mfa')) ?>">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label for="code">Six-digit authentication code</label>
<input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="000000" style="letter-spacing: 0.25em; font-size: 1.25rem; text-align: center;"></div>
<button class="button" type="submit">Verify and continue</button>
</form>

<p style="margin-top: 1.5rem; text-align: center;"><a href="<?= View::escape(Url::to('/mfa/recover')) ?>">Lost access to your authenticator? Use a recovery code</a></p>
</div></section>
