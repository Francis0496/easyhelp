<?php use EasyHelp\Core\Url;use EasyHelp\Core\View; ?>
<section class="hero"><div class="eyebrow">Birth notification</div><h1>Create draft notification</h1><p class="lede">Use fictional demonstration information only.</p></section>
<?php foreach($errors as $e):?><div class="alert alert--error"><?= View::escape($e) ?></div><?php endforeach;?>
<form method="post" action="<?= Url::to('/births') ?>" class="birth-form"><input type="hidden" name="_token" value="<?= View::escape($csrf) ?>">
<fieldset class="card"><legend>Child and event</legend><div class="form-grid">
<?php foreach(['child_first_name'=>'First name','child_middle_name'=>'Middle name','child_last_name'=>'Last name'] as $n=>$l):?><div class="field"><label><?= $l ?><input name="<?= $n ?>"></label></div><?php endforeach;?>
<div class="field"><label>Sex<select name="child_sex" required><option value="">Select</option><option>MALE</option><option>FEMALE</option><option>INTERSEX</option><option>NOT_STATED</option></select></label></div>
<div class="field"><label>Date of birth<input type="date" name="birth_date" max="<?= date('Y-m-d') ?>" required></label></div><div class="field"><label>Time<input type="time" name="birth_time"></label></div>
<div class="field"><label>Place of birth<input name="place_of_birth" required></label></div><div class="field"><label>Birth type<select name="birth_type"><option>SINGLE</option><option>TWIN</option><option>TRIPLET</option><option>OTHER_MULTIPLE</option></select></label></div>
<div class="field"><label>District<select name="district_id" required><?php foreach($districts as $d):?><option value="<?= $d['id'] ?>"><?= View::escape($d['name']) ?></option><?php endforeach;?></select></label></div>
<div class="field"><label>Chiefdom<select name="chiefdom_id"><option value="">None</option><?php foreach($chiefdoms as $c):?><option value="<?= $c['id'] ?>"><?= View::escape($c['name']) ?></option><?php endforeach;?></select></label></div>
<div class="field"><label>Town<select name="town_id"><option value="">None</option><?php foreach($towns as $t):?><option value="<?= $t['id'] ?>"><?= View::escape($t['name']) ?></option><?php endforeach;?></select></label></div>
<div class="field"><label>Health facility<select name="health_facility_id"><option value="">None</option><?php foreach($facilities as $f):?><option value="<?= $f['id'] ?>"><?= View::escape($f['name']) ?></option><?php endforeach;?></select></label></div></div></fieldset>
<fieldset class="card"><legend>Parents</legend><div class="form-grid"><?php foreach(['mother_first_name'=>'Mother first name','mother_last_name'=>'Mother last name','father_first_name'=>'Father first name','father_last_name'=>'Father last name'] as $n=>$l):?><div class="field"><label><?= $l ?><input name="<?= $n ?>"></label></div><?php endforeach;?></div></fieldset>
<fieldset class="card"><legend>Informant</legend><div class="form-grid"><?php foreach(['informant_first_name'=>'First name','informant_last_name'=>'Last name','informant_relationship'=>'Relationship','informant_phone'=>'Phone','informant_email'=>'Email','informant_address'=>'Address'] as $n=>$l):?><div class="field"><label><?= $l ?><input name="<?= $n ?>" <?= in_array($n,['informant_first_name','informant_last_name','informant_relationship'])?'required':'' ?>></label></div><?php endforeach;?></div></fieldset>
<button class="button" type="submit">Save draft</button></form>

