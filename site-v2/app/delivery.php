<?php
$delivery=$premium['delivery'];
$terms=['SEO','GEO + AEO','AAO','SXO + CRO','WPO','A11Y','Trust & Tracking'];
?>
<section class="delivery block" id="incluido" aria-labelledby="delivery-title">
<svg class="delivery-lines" aria-hidden="true" viewBox="0 0 640 420" fill="none">
<?php for($i=0;$i<18;$i++): ?>
<path pathLength="1" d="M-25 <?=240+$i*8?> C 152 <?=408+$i*15?> 289 <?=$i*9?> 430 <?=140+$i*13?> S 532 <?=451-$i*10?> 707 <?=95+$i*21?>"/>
<?php endfor ?>
</svg>
<div class="delivery-intro">
<p class="label"><?=h($delivery['label'])?></p>
<h2 id="delivery-title"><?=titlePair($delivery['title'])?></h2>
<p><?=h($delivery['intro'])?></p>
<a href="#semanal" class="visit"><?=h($delivery['weekly'])?> <i class="arrow down"></i></a>
</div>
<div class="delivery-list">
<?php foreach($delivery['items'] as $i=>[$benefit,$detail]): ?>
<details <?=$i===0?'open':''?>>
<summary><span><?=h($terms[$i])?></span><?=h($benefit)?><i aria-hidden="true"></i></summary>
<div class="delivery-copy"><p><?=h($detail)?></p>
<?php if($terms[$i]==='WPO'): ?>
<figure class="speed-result">
<p><?=$lang==='en'?'3.6':'3,6'?> s <span>→</span> <?=$lang==='en'?'1.6':'1,6'?> s</p>
<figcaption><?=h($delivery['result'])?><span><?=h($delivery['method'])?></span></figcaption>
<a class="visit" href="<?=$home?>portfolio/arboristra/"><?=h($port['read'])?> <i class="arrow"></i></a>
</figure>
<?php endif ?>
</div></details>
<?php endforeach ?>
</div>
</section>
<section class="weekly block" id="semanal" aria-labelledby="weekly-title">
<div class="week-opening">
<div><p class="label"><?=h($delivery['weekLabel'])?></p>
<h2 id="weekly-title"><?=titlePair($delivery['weekTitle'])?></h2></div>
<p><?=h($delivery['weekIntro'])?></p>
</div>
<div class="week-example">
<p class="label"><?=h($delivery['example'])?></p>
<h3><?=h($delivery['problem'])?></h3>
<ol class="week-cycle">
<?php foreach($delivery['cycle'] as $i=>[$step,$action]): ?>
<li><span aria-hidden="true">0<?=$i+1?></span><h4><?=h($step)?></h4><p><?=h($action)?></p></li>
<?php endforeach ?>
</ol>
</div>
<a class="pill" href="#registo"><?=h($t['cta'][0])?> <i class="arrow up"></i></a>
</section>
