<?php if($feed): ?>
<section class="block journal">
<?php if($route!=='blog'): ?><div class="row heading"><h2><?=h($svc!==false?$t['related']:'Blog')?></h2><a class="visit" href="<?=$home?>blog/"><?=h($t['more'])?> <i class="arrow"></i></a></div><?php endif ?>
<div class="posts <?=count($feed)===1?'single':''?>">
<?php foreach($feed as $key=>$record): $item=$record['translations'][$lang]; ?>
<a class="post reveal" href="<?=linkTo($lang,$key)?>">
<?=picture($record['service'],'',true,'(max-width:760px) 90vw,33vw')?>
<div><small><?=h($t['areas'][array_search($record['service'],SERVICES)])?> &nbsp; · &nbsp; <time datetime="<?=h($record['date'])?>"><?=date('d.m.Y',strtotime($record['date']))?></time></small>
<h3><?=h($item['title'])?></h3><p><?=h($item['summary'])?></p><span class="round"><i class="arrow"></i></span></div></a>
<?php endforeach ?></div></section>
<?php endif ?>
