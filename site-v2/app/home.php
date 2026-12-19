<div id="inicio" class="opening">
<div class="stage" aria-hidden="true"><?=picture('abertura','',false,'(max-width:680px) 1180px, 100vw')?>
<svg class="orbit" viewBox="0 0 1440 900" preserveAspectRatio="none" fill="none">
<defs><linearGradient id="luz" x1="0" x2="1" y1="0" y2="0"><stop stop-color="#fff" stop-opacity="0"/><stop offset=".18" stop-color="#c1fdfd"/><stop offset=".46" stop-color="#fff"/><stop offset=".85" stop-color="#8ff0ff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient></defs>
<g stroke="url(#luz)"><path pathLength="1" d="M1040 -30 C595 84 232 433 442 476 C679 524 1106 330 1290 243" /><path pathLength="1" d="M1100 -45 C621 100 243 417 430 468 C592 513 1035 370 1260 248"/></g>
</svg>
</div>
<section class="hero">
<h1><span><?=h($t['hero'][0])?></span> <span><?=h($t['hero'][1])?></span> <em><?=h($t['hero'][2])?></em></h1>
<div class="intro"><p><?=h($t['intro'])?></p>
<a class="pill" href="<?=$home?>portfolio/"><?=h($t['see'])?> <i class="arrow"></i></a></div>
<a class="scrollcue" href="#depois" aria-label="<?=h($t['after'])?>"><i class="arrow down"></i></a>
</section>
<section class="bridge" id="depois">
<div class="bridge-copy reveal">
<p class="label"><?=h($t['after'])?></p>
<div class="mode"><span><?=h($t['modes'][0])?></span><button aria-label="<?=h($t['modes'][1])?>" role="switch" aria-checked="false" id="mode"><span></span></button><span><?=h($t['modes'][1])?></span></div>
<div class="answer" aria-live="polite">
<?php foreach([0,1] as $i): ?><div <?=$i?'hidden':''?>><h2><?=h($t['arrived'])?><br><em><?=h($t['question'][$i])?></em></h2>
<p><?=h($t['answers'][$i])?></p></div><?php endforeach ?>
</div></div></section></div>
<section id="servicos" class="block">
<div class="section-title reveal"><p class="label"><?=h($t['nav'][0])?></p><h2><?=titlePair($t['three'])?></h2></div>
<div class="panels">
<?php foreach(SERVICES as $i=>$item): ?>
<a class="service reveal" href="<?=$home.$item?>/">
<span class="stitle"><?=h($t['areas'][$i])?></span>
<span class="service-art"><img src="/assets/<?=$item?>-sm.webp" width="512" height="1024" loading="lazy" decoding="async" alt=""></span>
<span class="bottom"><span><?=h($t['panels'][$i])?></span><span class="round"><i class="arrow"></i></span></span></a>
<?php endforeach ?>
</div></section>
<?php require __DIR__.'/work.php'; ?>
<section id="processo" class="block">
<div class="section-title reveal"><p class="label"><?=h($t['journey'])?></p><h2><?=titlePair($t['how'])?></h2></div>
<div class="narrative">
<svg viewBox="0 0 1300 380" fill="none" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M-20 240C110 290 146 -60 284 76S439 344 651 193 895 -51 984 146 1178 358 1330 139"/></svg>
<div class="steps">
<?php foreach($t['areas'] as $i=>$name): ?><article class="reveal"><small><?=h($name)?></small><h3><?=titlePair($t['step'.($i+1)])?></h3><p><?=h($t['story'][$i])?></p></article><?php endforeach ?>
</div><div class="dial" aria-hidden="true"><div>0</div><div class="roll"><div>1<br>2<br>3</div></div></div>
</div><p class="note"><?=h($t['example'])?></p></section>
<?php $feed=array_slice($posts,0,3,true);require __DIR__.'/feed.php'; ?>
