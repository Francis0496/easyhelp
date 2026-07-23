<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
?>
<section class="hero"><div class="eyebrow">Secure interoperability</div><h1>API clients</h1>
<p class="lede">Create agency clients, grant only required scopes, and issue revocable credentials. Plaintext tokens are displayed once.</p></section>
<?php foreach($errors as$error):?><p class="alert--error"><?=View::escape($error)?></p><?php endforeach;?>
<?php if($issuedToken):?><div class="notice"><strong>Copy this token now. It will not be shown again.</strong><p class="verification-url"><?=View::escape($issuedToken)?></p></div><?php endif;?>
<div class="grid"><section class="card"><h2>Create client</h2><form class="form-stack" method="post" action="<?=View::escape(Url::to('/admin/api-clients'))?>">
<input type="hidden" name="_token" value="<?=View::escape($csrf)?>">
<label class="field">Agency<select name="government_agency_id" required><?php foreach($agencies as$a):?><option value="<?=(int)$a['id']?>"><?=View::escape($a['name'])?></option><?php endforeach;?></select></label>
<label class="field">Client name<input name="name" required minlength="3" maxlength="160"></label>
<label class="field">Requests per minute<input type="number" name="rate_limit_per_minute" min="1" max="1000" value="60" required></label>
<fieldset><legend>Scopes</legend><?php foreach($scopes as$s):?><label><input type="checkbox" name="scope_ids[]" value="<?=(int)$s['id']?>"> <?=View::escape($s['name'])?> — <?=View::escape($s['description'])?></label><br><?php endforeach;?></fieldset>
<button class="button" type="submit">Create API client</button></form></section>
<section class="card"><h2>Issue token</h2><form class="form-stack" method="post" action="<?=View::escape(Url::to('/admin/api-clients/token'))?>">
<input type="hidden" name="_token" value="<?=View::escape($csrf)?>"><label class="field">Active client<select name="client_id"><?php foreach($clients as$c)if($c['status']==='ACTIVE'):?><option value="<?=(int)$c['id']?>"><?=View::escape($c['name'])?></option><?php endif;?></select></label>
<label class="field">Lifetime in days<input type="number" name="days" min="1" max="365" value="90"></label><button class="button" type="submit">Issue one-time token</button></form></section></div>
<section class="card table-card"><h2>Registered clients</h2><div class="table-scroll"><table><thead><tr><th>Identifier</th><th>Name</th><th>Agency</th><th>Scopes</th><th>Limit</th><th>Status</th></tr></thead><tbody>
<?php foreach($clients as$c):?><tr><td><?=View::escape($c['client_identifier'])?></td><td><?=View::escape($c['name'])?></td><td><?=View::escape($c['agency_name'])?></td><td><?=View::escape($c['scopes']?:'None')?></td><td><?=(int)$c['rate_limit_per_minute']?>/min</td><td><?=View::escape($c['status'])?></td></tr><?php endforeach;?>
</tbody></table></div></section>
<section class="card table-card"><h2>Issued tokens</h2><div class="table-scroll"><table><thead><tr><th>Client</th><th>Prefix</th><th>Expires</th><th>Last used</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($tokens as$t):?><tr><td><?=View::escape($t['client_name'])?></td><td><?=View::escape($t['token_prefix'])?>…</td><td><?=View::escape($t['expires_at'])?></td><td><?=View::escape($t['last_used_at']?:'Never')?></td><td><?=View::escape($t['status'])?></td><td><?php if($t['status']==='ACTIVE'):?><form method="post" action="<?=View::escape(Url::to('/admin/api-clients/token/revoke'))?>"><input type="hidden" name="_token" value="<?=View::escape($csrf)?>"><input type="hidden" name="token_id" value="<?=(int)$t['id']?>"><button class="button button--danger" type="submit">Revoke</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div></section>
