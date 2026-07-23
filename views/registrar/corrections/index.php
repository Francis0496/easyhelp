<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
use EasyHelp\Services\AuthService;
?>
<section class="hero"><div class="eyebrow">Controlled amendments</div><h1>Correction requests</h1><p class="lede">Approved civil records are changed only through reviewed, versioned requests.</p></section>
<?php foreach($errors as$e):?><p class="alert--error"><?=View::escape($e)?></p><?php endforeach;?>
<?php if(AuthService::can('births.correct')||AuthService::can('deaths.correct')):?><section class="card"><h2>Request a correction</h2><form class="form-grid" method="post" action="<?=View::escape(Url::to('/corrections'))?>">
<input type="hidden" name="_token" value="<?=View::escape(\EasyHelp\Core\Csrf::token())?>">
<label class="field">Record type<select name="record_type" id="correction-type"><option value="birth">Birth</option><option value="death">Death</option></select></label>
<label class="field">Record ID<input type="number" min="1" name="record_id" required></label>
<label class="field">Field<select name="field_name"><optgroup label="Birth"><option value="birth_date">Birth date</option><option value="birth_time">Birth time</option><option value="place_of_birth">Place of birth</option><option value="birth_type">Birth type</option></optgroup><optgroup label="Death"><option value="death_date">Death date</option><option value="death_time">Death time</option><option value="place_of_death">Place of death</option><option value="residence">Residence</option><option value="cause_details">Cause details</option></optgroup></select></label>
<label class="field">Proposed value<input name="new_value" maxlength="500" required></label>
<label class="field">Reason<textarea name="reason" minlength="10" maxlength="1000" required></textarea></label><button class="button" type="submit">Submit request</button></form></section><?php endif;?>
<section class="card table-card"><h2>History and review queue</h2><div class="table-scroll"><table><thead><tr><th>Date</th><th>Registration</th><th>Type</th><th>Requester</th><th>Status</th></tr></thead><tbody>
<?php if(!$corrections):?><tr><td colspan="5">No correction requests.</td></tr><?php endif;?><?php foreach($corrections as$c):?><tr><td><?=View::escape($c['created_at'])?></td><td><a href="<?=View::escape(Url::to('/corrections/'.$c['id']))?>"><?=View::escape($c['registration_number'])?></a></td><td><?=$c['birth_record_id']?'Birth':'Death'?></td><td><?=View::escape($c['requester_name'])?></td><td><?=View::escape($c['status'])?></td></tr><?php endforeach;?>
</tbody></table></div></section>
