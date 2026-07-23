<?php
declare(strict_types=1);
use EasyHelp\Core\Url;
use EasyHelp\Core\View;
?>
<section class="auth-shell"><div class="auth-panel">
<div class="eyebrow">Authorized access</div><h1>Sign in to EasyHelp</h1>
<p class="lede">Access is logged and controlled by explicit permissions.</p>
<?php if ($error): ?><div class="alert alert--error" role="alert"><?= View::escape($error) ?></div><?php endif; ?>
<form method="post" action="<?= View::escape(Url::to('/login')) ?>" class="form-stack">
<input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<div class="field"><label for="identifier">Username or email</label><input id="identifier" name="identifier" maxlength="254" autocomplete="username" required></div>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" maxlength="4096" autocomplete="current-password" required></div>
<button class="button" type="submit">Sign in securely</button>
</form></div></section>

