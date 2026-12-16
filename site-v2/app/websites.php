<section class="storyboard showcase" id="projetos-web">
<?php
$examples=[];
foreach($works as $work)$examples[$work['image']]=$work;
$desktopArt='/assets/kb';
$mobileArt='/assets/arbor';
require __DIR__.'/visual.php';
?>
<div class="chapters">
<?php foreach($premium['steps'] as $i=>[$headline,$text]):
$example=[null,$examples['kb'],$examples['arbor']][$i];
$device=$i===1?'deskonly':'phoneonly';
?>
<section class="story-step">
<?php if($example): ?>
<a class="mock" href="/assets/<?=h($example['image'])?>-<?=$device?>.webp" target="_blank" rel="noopener">
<?=cover($example,$device,$port[$i===1?'altDesk':'altPhone'].' · '.$example['name'],true)?>
<span aria-hidden="true">+</span><b><?=h($port[$i===1?'altDesk':'altPhone'])?></b></a>
<?php endif ?>
<div class="story-copy">
<p class="label"><?=h($example['name']??$premium['label'])?></p>
<h2><?=h($headline)?></h2>
<p><?=h($text)?></p>
<?php if($example): ?><a href="<?=linkTo($lang,'portfolio/'.$example['slug'])?>" class="visit"><?=h($port['read'])?> <i class="arrow"></i></a><?php endif ?>
<?php if($i===0||$i===2): ?><a href="#registo" class="pill"><?=h($t['cta'][0])?> <i class="arrow up"></i></a><?php endif ?>
</div>
</section>
<?php endforeach ?>
</div>
</section>
<?php require __DIR__.'/delivery.php'; ?>
