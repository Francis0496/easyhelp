<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
use EasyHelp\Services\AuthService;
$type=$correction['birth_record_id']?'birth':'death';
?>
<section class="hero"><div class="eyebrow">Controlled amendment</div><h1>Correction #<?=(int)$correction['id']?></h1></section>
<?php foreach($errors as$e):?><p class="alert--error"><?=View::escape($e)?></p><?php endforeach;?>
<section class="card"><dl class="status-list"><div class="status-row"><dt>Registration</dt><dd><?=View::escape($correction['registration_number'])?></dd></div><div class="status-row"><dt>Type</dt><dd><?=ucfirst($type)?></dd></div><div class="status-row"><dt>Status</dt><dd><?=View::escape($correction['status'])?></dd></div><div class="status-row"><dt>Requester</dt><dd><?=View::escape($correction['requester_name'])?></dd></div><div class="status-row"><dt>Reason</dt><dd><?=View::escape($correction['reason'])?></dd></div>
<?php foreach($correction['changes']as$field=>$value):?><div class="status-row"><dt>Proposed <?=View::escape(str_replace('_',' ',$field))?></dt><dd><?=View::escape($value)?></dd></div><?php endforeach;?>
<?php if($correction['review_notes']):?><div class="status-row"><dt>Review notes</dt><dd><?=View::escape($correction['review_notes'])?></dd></div><?php endif;?></dl></section>
<?php if($correction['status']==='REQUESTED'&&AuthService::can($type.'s.approve')):?><section class="card"><h2>Review decision</h2><form class="form-stack" method="post" action="<?=View::escape(Url::to('/corrections/decision'))?>"><input type="hidden" name="_token" value="<?=View::escape($csrf)?>"><input type="hidden" name="id" value="<?=(int)$correction['id']?>"><label class="field">Review notes<textarea name="review_notes" minlength="5" maxlength="1000" required></textarea></label><div class="admin-actions"><button class="button" name="action" value="approve">Approve and apply</button><button class="button button--danger" name="action" value="reject">Reject</button></div></form></section><?php endif;?>
