<?php
$next=($idxWork+1)%count($works);
$name=$project['name'];
$approved=$project['review'][$lang]??null;

?>
<article class="project tone-<?=h($project['image'])?>">
<div class="project-title">
<a class="visit" href="<?=$home?>portfolio/"><i class="arrow left"></i><?=h($t['nav'][1])?></a>
<h1><?=h($name)?></h1>
<div class="row"><p><?=h($t['categories'][$idxWork])?></p>
<a class="visit live" href="<?=h($project['url'])?>" target="_blank" rel="noopener noreferrer"><?=h($t['visit'])?> <i class="arrow"></i></a></div>
</div>
<?php $source='/assets/'.h($project['image']); ?>
<div class="storyboard">
<?php $desktopArt=$mobileArt=$source;require __DIR__.'/visual.php'; ?>
<div class="chapters">
<?php foreach([
    ['background','heading','history','challenge',null,null],
    ['desktop','designTitle','design','interaction','deskonly','altDesk'],
    ['mobile','phoneTitle','phone',null,'phoneonly','altPhone']
] as $i=>[$label,$headline,$para,$more,$device,$alt]): ?>
<section class="story-step">
<?php if($device): ?>
<a class="mock" href="<?=$source?>-<?=$device?>.webp" target="_blank" rel="noopener">
<?=cover($project,$device,$port[$alt].' · '.$name,true)?>
<span aria-hidden="true">+</span><b><?=h($port[$alt])?></b></a>
<?php endif ?>
<div class="story-copy">
<p class="label"><?=h($port[$label])?></p>
<h2><?=h($story[$headline])?></h2>
<p><?=h($story[$para])?></p>
<?php if($more): ?><p><?=h($story[$more])?></p><?php endif ?>
</div>
</section>
<?php endforeach ?>
</div>
</div>
<?php if($approved): ?>
<section class="review reveal" aria-labelledby="review-title" data-nosnippet>
<h2 id="review-title" class="label"><?=h($port['review'])?></h2>
<blockquote>“<?=h($approved)?>”</blockquote>
<p class="signature"><?=h($project['review']['author']??$name)?></p>
</section>
<?php endif ?>
<div class="project-end">
<?php if($next!==$idxWork): ?><a href="<?=linkTo($lang,$workRoutes[$next])?>" class="next-work"><span class="label"><?=h($port['next'])?></span><?=h($works[$next]['name'])?> <i class="arrow right"></i></a><?php endif ?>
<a class="pill" href="<?=$home?>websites/#registo"><?=h($port['cta'])?> <i class="arrow"></i></a>
</div>
</article>
