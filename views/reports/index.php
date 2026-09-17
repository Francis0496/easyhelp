<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
$query=http_build_query(array_filter(['from'=>$filters['from'],'to'=>$filters['to'],'district_id'=>$filters['district_id'],'status'=>$filters['status']],fn($v)=>$v!==''&&$v!==0));
$labels=['births_by_district'=>'Births by district','births_by_sex'=>'Births by sex','births_by_month'=>'Births by month','births_by_facility'=>'Births by health facility','births_by_status'=>'Birth registration status','deaths_by_district'=>'Deaths by district','deaths_by_sex'=>'Deaths by sex','deaths_by_month'=>'Deaths by month','deaths_by_cause'=>'Deaths by cause category','deaths_by_status'=>'Death registration status','certificates_by_type'=>'Certificates issued','verifications_by_outcome'=>'Verification outcomes'];
?>
<section class="hero no-print"><div class="eyebrow">Privacy-aware analytics</div><h1>Civil registration reports</h1>
<p class="lede">Aggregate operational statistics only. Category counts below <?= (int)$threshold ?> are suppressed as “&lt;<?= (int)$threshold ?>”.</p></section>
<?php if($error):?><p class="alert--error"><?=View::escape($error)?></p><?php endif;?>
<form class="card report-filters no-print" method="get" action="<?=View::escape(Url::to('/reports'))?>">
<label class="field">From<input type="date" name="from" value="<?=View::escape($filters['from'])?>"></label>
<label class="field">To<input type="date" name="to" value="<?=View::escape($filters['to'])?>"></label>
<label class="field">District<select name="district_id"><option value="">All authorized districts</option><?php foreach($districts as$d):?><option value="<?=(int)$d['id']?>" <?=$filters['district_id']==$d['id']?'selected':''?>><?=View::escape($d['name'])?></option><?php endforeach;?></select></label>
<label class="field">Status<select name="status"><option value="">All statuses</option><?php foreach(['DRAFT','SUBMITTED','UNDER_REVIEW','APPROVED','REJECTED','CORRECTION_REQUESTED','CERTIFICATE_ISSUED','ARCHIVED']as$s):?><option <?=$filters['status']===$s?'selected':''?>><?=View::escape($s)?></option><?php endforeach;?></select></label>
<button class="button" type="submit">Apply filters</button><button class="button" type="button" onclick="window.print()">Print report</button></form>
<section class="metric-grid">
<?php foreach(['births'=>'Birth registrations','deaths'=>'Death registrations','certificates'=>'Certificates issued','verifications'=>'Verification requests','late_births'=>'Late birth registrations']as$key=>$label):?>
<article class="card"><div class="eyebrow"><?=View::escape($label)?></div><p class="metric"><?=View::escape((new \EasyHelp\Services\ReportService())->displayCount((int)$report['totals'][$key]))?></p></article><?php endforeach;?></section>
<div class="report-grid"><?php foreach($labels as$key=>$title):?><section class="card report-card"><div class="report-card__head"><h2><?=View::escape($title)?></h2>
<a class="no-print" href="<?=View::escape(Url::to('/reports/export').'?'.($query?$query.'&':'').'dataset='.$key)?>">Export CSV</a></div>
<?php if(!$report[$key]):?><p>No aggregated data for these filters.</p><?php else:?><div class="bar-list"><?php $max=max(array_column($report[$key],'total'));foreach($report[$key]as$row):$display=(new \EasyHelp\Services\ReportService())->displayCount((int)$row['total']);?>
<div class="bar-item"><div class="bar-label"><span><?=View::escape($row['label'])?></span><strong><?=View::escape($display)?></strong></div><div class="bar-track"><span style="width:<?=\EasyHelp\Services\ReportService::calculateBarWidth((int)$row['total'],$max)?>%"></span></div></div>
<?php endforeach;?></div><?php endif;?></section><?php endforeach;?></div>
