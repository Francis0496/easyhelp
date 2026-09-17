<?php
declare(strict_types=1);
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="auth-shell"><div class="auth-panel">
<div class="eyebrow">Emergency authentication</div><h1>Use MFA recovery code</h1>
<p class="lede">Enter one of the 8-character recovery codes generated when you set up your authenticator (formatted as <code>XXXX-XXXX</code>).</p>

<?php if (!empty($error)): ?>
<div class="alert alert--error" role="alert"><?= View::escape($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= View::escape(Url::to('/mfa/recover')) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label for="recovery_code">Recovery code</label>
<input id="recovery_code" name="recovery_code" maxlength="10" placeholder="e.g. A1B2-C3D4" autocomplete="off" required style="font-family: monospace; letter-spacing: 0.1em; text-transform: uppercase;">
<small>Each code can only be used once. Once used, it is permanently consumed.</small></div>
<button class="button" type="submit">Verify recovery code</button>
</form>

<p style="margin-top: 1.5rem; text-align: center;"><a href="<?= View::escape(Url::to('/mfa')) ?>">← Return to authenticator code prompt</a></p>
<p style="margin-top: 0.5rem; text-align: center;"><small>If you have lost all recovery codes, contact a system administrator to perform an administrative MFA reset.</small></p>
</div></section>
