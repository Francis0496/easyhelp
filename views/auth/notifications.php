<?php
declare(strict_types=1);
use EasyHelp\Core\{Url,View};
?>
<section class="hero"><div class="eyebrow">In-system messages</div><h1>Notifications</h1><p class="lede"><?= (int)$unread ?> unread notification(s).</p></section>
<?php if($unread):?><form method="post" action="<?=View::escape(Url::to('/notifications/read'))?>" class="no-print"><input type="hidden" name="_token" value="<?=View::escape($csrf)?>"><input type="hidden" name="all" value="1"><button class="button">Mark all as read</button></form><?php endif;?>
<section class="card table-card"><div class="notification-list"><?php if(!$notifications):?><p>No notifications.</p><?php endif;?><?php foreach($notifications as$n):?><article class="notification-item <?=$n['read_at']?'':'notification-item--unread'?>"><div><h2><?=View::escape($n['title'])?></h2><p><?=View::escape($n['message'])?></p><small><?=View::escape($n['created_at'])?></small></div><?php if(!$n['read_at']||$n['action_url']):?><form method="post" action="<?=View::escape(Url::to('/notifications/read'))?>"><input type="hidden" name="_token" value="<?=View::escape($csrf)?>"><input type="hidden" name="id" value="<?=(int)$n['id']?>"><input type="hidden" name="action_url" value="<?=View::escape($n['action_url']?:'')?>"><button class="button"><?=$n['action_url']?'Open':'Mark read'?></button></form><?php endif;?></article><?php endforeach;?></div></section>
