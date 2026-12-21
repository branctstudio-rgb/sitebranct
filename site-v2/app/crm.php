<?php
$ui=$crm['ui'];$money=$crm['money'];$modules=$crm['modules'];
$groups=[['dashboard','calendar','tasks','pipeline','email','inbox'],['ai'],['clients','finance','catalog','orders'],['marketing','ads','blog']];
$steps=['clients','pipeline','finance'];
$fmt=fn($v)=>$lang==='en'?'€'.number_format($v):number_format($v,0,',',$lang==='pt'?' ':'.').' €';
?>
<p class="sample-note"><?=h($crm['demo'])?></p>
<div class="crm-journey" id="demonstracao">
<div class="crm-pin" aria-hidden="true">
<div class="crm-canvas">
<svg class="crm-loops" viewBox="0 0 760 640" fill="none" preserveAspectRatio="xMidYMid slice">
<?php for($i=0;$i<12;$i++): ?><ellipse cx="355" cy="328" rx="<?=330+$i*16?>" ry="<?=191+$i*10?>" transform="rotate(<?=26-$i*5?> 355 328)" stroke="currentColor"/><?php endfor ?>
</svg>
<div class="crm-frames"></div>
<span class="crm-caption"><?=h($crm['demo'])?></span>
</div></div>
<div class="crm-path">
<?php foreach($crm['stages'] as $i=>[$headline,$text]): ?>
<section class="crm-step">
<div class="sample-window" aria-hidden="true">
<div class="sample-bar"><span><b>B</b> Branct<span>.crm</span></span><i></i><i></i><i></i></div>
<div class="sample-main">
<strong><?=h($modules[$steps[$i]][0])?></strong>
<?php if($i===0): ?>
<div class="sample-person"><b>IM</b><div>Inês Martins<span><?=h($ui['company'])?></span></div></div>
<div class="sample-pair"><span><?=h($ui['owner'])?></span>Joana Santos</div>
<div class="sample-pair"><span><?=h($ui['origin'])?></span>Website</div>
<div class="sample-reminder"><span><?=h($ui['next'])?></span><?=h($ui['call'])?></div>
<?php elseif($i===1): ?>
<div class="deal-steps"><?php foreach(['opportunity','proposal','won'] as $key): ?><span><?=h($ui[$key])?></span><?php endforeach ?></div>
<div class="deal-card"><span>Inês Martins</span><strong><?=h($ui['caption'])?></strong><div class="sample-pair"><span><?=h($ui['value'])?></span><?=$fmt(2400)?></div></div>
<?php else: ?>
<div class="sample-metrics"><?php foreach(['today'=>4200,'collect'=>2400,'pay'=>3800] as $key=>$v): ?><div><span><?=h($ui[$key])?></span><b><?=$fmt($v)?></b></div><?php endforeach ?></div>
<div class="sample-pair"><span>Inês Martins</span><?=$fmt(2400)?></div>
<div class="sample-pair"><span><?=h($ui['due'])?></span><?=h($ui['day'])?> 5</div>
<div class="sample-pair"><span><?=h($ui['open'])?></span><b><?=$fmt(2400)?></b></div>
<?php endif ?>
</div></div>
<div class="crm-copy">
<p class="label">0<?=$i+1?> &nbsp; / &nbsp; <?=h($modules[$steps[$i]][0])?></p>
<h2><?=h($headline)?></h2>
<p><?=h($text)?></p>
<?php if($i===0): ?><a href="<?=h($primaryHref)?>" class="pill"><?=h($t['cta'][1])?> <i class="arrow"></i></a><?php endif ?>
<?php if($i===2): ?><a href="#financeiro" class="visit"><?=h($money['example'])?> <i class="arrow down"></i></a><?php endif ?>
</div></section>
<?php endforeach ?>
</div>
</div>
<section class="crm-fin block" id="financeiro" aria-labelledby="finance-heading">
<div>
<p class="label"><?=h($money['label'])?></p>
<h2 id="finance-heading"><?=titlePair($money['title'])?></h2>
<p><?=h($money['lead'])?></p>
<p><?=h($money['explain'])?></p>
<a class="pill" href="<?=h($primaryHref)?>"><?=h($t['cta'][1])?> <i class="arrow"></i></a>
</div>
<div class="cash-demo">
<h3><?=h($money['example'])?></h3>
<p><?=h($crm['demo'])?></p>
<div class="cash-controls" hidden>
<fieldset><legend><?=h($money['delay'])?></legend>
<div><?php foreach($money['options'] as $i=>$opt): ?><label><input type="radio" name="delay" value="<?=$i*7?>" <?=$i===0?'checked':''?>><span><?=h($opt)?></span></label><?php endforeach ?></div></fieldset>
<label class="expense"><input type="checkbox" id="extra-cost"> <?=h($money['extra'])?></label>
</div>
<div class="cash-graph" hidden>
<svg viewBox="0 0 480 165" fill="none" preserveAspectRatio="none" aria-hidden="true">
<defs><linearGradient id="wash" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#1ba99b" stop-opacity=".3"/><stop offset="1" stop-color="#1ba99b" stop-opacity="0"/></linearGradient></defs>
<path d="M0 26H480 M0 66H480 M0 106H480 M0 146H480" stroke="#bccfce" stroke-dasharray="4 5"/>
<path id="cash-fill" fill="url(#wash)"/><path id="cash-line" stroke="#08675c" stroke-width="3" vector-effect="non-scaling-stroke" stroke-linejoin="round"/>
<circle id="low-point" r="5" fill="#064f46" stroke="white" stroke-width="2"/>
</svg><div><?php foreach([0,5,10,15,20,25,30] as $day): ?><span><?=$day?></span><?php endforeach ?></div></div>
<div class="forecast" aria-live="polite" aria-atomic="true">
<div><?=h($money['min'])?><strong id="lowest"><?=$fmt(2800)?></strong></div>
<div><?=h($money['final'])?><strong id="closing"><?=$fmt(2800)?></strong></div>
</div>
<details><summary><?=h($money['summary'])?></summary><p><?=h($money['inputs'])?></p></details>
<button type="button" class="cash-reset" hidden><?=h($money['reset'])?></button>
</div>
</section>
<?php $ai=$crm['ai']; ?>
<section class="crm-ai block" id="assistentes" aria-labelledby="ai-title">
<div class="ai-intro reveal">
<p class="label"><?=h($modules['ai'][0])?></p>
<h2 id="ai-title"><?=titlePair($ai['title'])?></h2>
<p><?=h($ai['intro'])?></p>
</div>
<div class="ai-preview">
<fieldset><legend><?=h($ai['choose'])?></legend>
<?php foreach($ai['samples'] as $i=>$item): ?>
<label><input name="example" value="<?=$i?>" type="radio" <?=$i===0?'checked':''?>><span><?=h($item[0])?></span></label>
<?php endforeach ?></fieldset>
<div aria-live="polite">
<?php foreach($ai['samples'] as [$topic,$question,$instruction,$answer]): ?>
<div class="ai-dialogue">
<p class="guide"><b><?=h($ai['instruction'])?></b><?=h($instruction)?></p>
<p class="customer"><?=h($question)?></p>
<p class="assistant"><b><?=h($ai['reply'])?></b><?=h($answer)?></p>
</div>
<?php endforeach ?>
</div>
<p class="ai-note"><?=h($ai['example'])?></p>
</div>
</section>
<section class="module-guide block" id="funcionalidades">
<div class="module-heading"><h2><?=titlePair($crm['explore'])?></h2><p><?=h($crm['scope'])?></p></div>
<div class="module-grid">
<?php foreach($groups as $g=>$items): ?>
<div class="module-section reveal">
<h3><?=h($crm['groups'][$g])?></h3>
<?php foreach($items as $item): [$name,$detail]=$modules[$item]; ?>
<details data-module="<?=$item?>" <?=$item==='finance'||$item==='dashboard'?'open':''?>>
<summary><?=h($name)?></summary>
<p><?=h($detail)?></p>
</details>
<?php endforeach ?>
</div>
<?php endforeach ?>
</div>
<a class="pill" href="<?=h($primaryHref)?>"><?=h($t['cta'][1])?> <i class="arrow"></i></a>
</section>
