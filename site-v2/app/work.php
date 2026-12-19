<?php $listing=$route==='portfolio'; $tag=$listing?'h2':'h3'; ?>
<section id="projetos" class="block <?=$listing?'collection':'selection'?>">
<div class="heading project-heading">
<div><p class="label"><?=h($t['nav'][1])?></p>
<?php if($listing): ?><h1><?=titlePair($t['works'])?></h1>
<?php else: ?><h2><?=titlePair($t['works'])?></h2><?php endif ?></div>
<?php if($listing): ?><p><?=h($port['intro'])?></p>
<?php else: ?><a class="visit" href="<?=$home?>portfolio/"><?=h($t['see'])?> <i class="arrow"></i></a><?php endif ?>
</div>
<div class="cases"><?php foreach($works as $idx=>$work): ?>
<a class="case <?=$listing?'':'reveal'?>" href="<?=linkTo($lang,$workRoutes[$idx])?>">
<div class="frame"><?=cover($work,'pair',$port[$work['image']]['altPair'],!$listing)?></div>
<div class="caption"><<?=$tag?>><?=h($work['name'])?></<?=$tag?>><p><?=h($t['categories'][$idx])?></p>
<span class="visit"><?=h($port['read'])?> <i class="arrow"></i></span></div>
</a>
<?php endforeach ?></div>
</section>
