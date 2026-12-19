<?php $f=$t['form'];$web=$svc===0;$a=$svc===2?$t['automation']:null;$premium=$t['premium']; ?>
<section class="offer theme-<?=$route?>">
<div class="pitch">
<div class="pitch-art" aria-hidden="true">
<svg viewBox="0 0 640 240" fill="none" focusable="false">
<defs><linearGradient id="arc"><stop stop-color="currentColor" stop-opacity="0"/><stop offset=".46" stop-color="currentColor"/><stop offset=".94" stop-color="currentColor" stop-opacity="0"/></linearGradient></defs>
<g stroke="url(#arc)" stroke-width=".9">
<path d="M-180 217C80 270 575 -63 795 58"/>
<path d="M-194 233C80 294 575 -80 810 70" opacity=".42"/>
<ellipse cx="288" cy="117" rx="291" ry="70" transform="rotate(-13 288 117)" opacity=".48"/>
</g>
<g fill="currentColor"><circle cx="92" cy="212" r="2.6"/><circle cx="509" cy="21" r="2.8"/></g>
</svg>
<img src="/assets/<?=$route?>-sm.webp" width="512" height="1024" alt="" fetchpriority="high">
</div>
<?php if($crm): ?><div class="crm-intro"><?php endif ?>
<p class="label"><?=h($web?$premium['name']:($a['name']??$t['areas'][$svc]))?></p>
<h1><?=titlePair($t['s'.$svc])?></h1>
<p><?=h($description)?></p>
<?php if($crm): ?>
<div class="trial-label"><span aria-hidden="true"></span><?=h($crm['trial'])?></div>
<div class="crm-access">
<a class="pill" href="<?=h($primaryHref)?>"><?=h($t['cta'][1])?> <i class="arrow"></i></a>
<a class="crm-login" href="https://app.branct.com/"><?=h($crm['login'])?></a>
</div>
<?php endif ?>
<div class="lead-actions">
<?php if(!$crm): ?><a class="pill" href="#registo"><?=h($t['cta'][$svc])?> <i class="arrow down"></i></a><?php endif ?>
<?php if($web): ?><a class="visit" href="#projetos-web"><?=h($premium['see'])?> <i class="arrow down"></i></a><a class="visit" href="#incluido"><?=h($premium['delivery']['anchor'])?> <i class="arrow down"></i></a>
<?php elseif($crm): ?><a class="visit" href="#demonstracao"><?=h($crm['see'])?> <i class="arrow down"></i></a>
<a class="visit" href="#funcionalidades"><?=h($crm['features'])?> <i class="arrow down"></i></a>
<?php else: ?>
<a class="visit" href="#demonstracao"><?=h($a['see'])?> <i class="arrow down"></i></a>
<a class="visit" href="#exemplos"><?=h($a['examples'])?> <i class="arrow down"></i></a>
<?php endif ?>
</div>
<?php if($crm): ?></div><?php endif ?>
</div>
<?php if(!$crm): ?>
<div class="form-wrap"><form id="registo" tabindex="-1" aria-labelledby="form-title" method="post" action="/api/leads" data-error="<?=h($f[8])?>" data-ok="<?=h($f[7])?>" data-pending="<?=h($f[6])?>" data-test="<?=h($f[10])?>">
<h2 id="form-title"><?=h($t['formTitle'][$svc])?></h2>
<p><?=h($t['hint'][$svc])?></p>
<input type="hidden" name="service" value="<?=$route?>">
<input type="hidden" name="locale" value="<?=$lang?>">
<input type="text" name="website_url" tabindex="-1" hidden autocomplete="off">
<?php if($web): ?>
<fieldset class="site-choice"><legend><?=h($premium['kind'])?></legend><div>
<?php foreach(['site','shop','landing'] as $k=>$key): ?>
<label><input type="radio" name="project_type" value="<?=$key?>"><span><?=h($premium['options'][$k])?></span></label>
<?php endforeach ?>
</div></fieldset><div class="lead-fields">
<?php elseif($a): ?>
<label><?=h($a['interest'])?>
<select name="process">
<?php foreach($a['flows'] as $i=>$flow): ?><option value="<?=$i?>"><?=h($flow[0])?></option><?php endforeach ?>
<option value="" selected><?=h($a['other'])?></option>
</select></label>
<div class="lead-fields">
<?php endif ?>
<?php foreach(['name','email'] as $i=>$field): ?>
<label><?=h($f[$i])?>
<input name="<?=$field?>" type="<?=$field==='email'?'email':'text'?>" autocomplete="<?=$field?>" maxlength="<?=$i===1?254:100?>" required <?=$i===0?'minlength="2"':''?>></label>
<?php endforeach ?>
<?php if($web): ?></div><label><?=h($premium['note'])?><textarea name="message" maxlength="1800" rows="2"></textarea></label>
<?php elseif($a): ?></div><label><span data-task-label data-optional="<?=h($a['note'])?>"><?=h($a['taskLabel'])?></span><textarea name="message" rows="2" required minlength="5" maxlength="1800" placeholder="<?=h($a['placeholder'])?>"></textarea></label><?php endif ?>
<div class="permission">
<label for="agree"><input type="checkbox" name="consent" id="agree" required><?=h($f[4])?></label>
<a href="<?=$home?>privacy/" target="_blank" rel="noopener"><?=h($t['privacy'])?></a>
</div>
<button class="pill" type="submit"><?=h($t['cta'][$svc])?> <i class="arrow"></i></button>
<?php if(PREVIEW): ?><small><?=h($f[9])?></small><?php endif ?>
<p role="status" aria-live="polite"></p>
</form></div>
<?php endif ?>
</section>
<?php if($web): require __DIR__.'/websites.php';elseif($crm): require __DIR__.'/crm.php';else: ?>
<?php $times=['23:47','23:49','23:52']; $ticket=$a['ticket']; ?>
<section class="night-sale" id="demonstracao" aria-label="<?=h($a['demo'])?>">
<?php foreach($a['story'] as $i=>$chapter): ?>
<article class="night-stop">
<div class="night-copy reveal">
<p class="label"><span>0<?=$i+1?> / 03</span> <time><?=$times[$i]?></time></p>
<h2><?=titlePair($chapter)?></h2>
<p><?=h($chapter[2])?></p>
<?php if($i===2): ?><a href="#registo" data-task="0" class="pill"><?=h($a['storyCta'])?> <i class="arrow up"></i></a><?php endif ?>
</div>
<div class="night-scene">
<div class="night-panel">
<div class="night-top">
<svg viewBox="-25 -25 50 50" width="38" height="38" aria-hidden="true">
<?php for($p=0;$p<8;$p++): ?><ellipse cy="-11" ry="12" rx="6.4" transform="rotate(<?=$p*45?>)" fill="currentColor"/><?php endfor ?>
<circle r="5" fill="#362352"/></svg>
<strong><?=h($a['shop'])?></strong><time><?=$times[$i]?></time>
</div>
<?php if($i!==2): ?>
<div class="night-chat">
<?php foreach(array_slice($chapter,3) as $k=>$line): ?>
<p class="<?=$k===1?'from-shop':'from-buyer'?>"><?=h($line)?></p>
<?php endforeach ?>
</div>
<?php else: ?>
<div class="night-bill">
<strong><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m7 12 3 3 7-7"/></svg><?=h($ticket[0])?></strong>
<div><span><?=h($ticket[1])?></span><b>42 €</b></div>
<div><span><?=h($ticket[2])?></span><b>6 €</b></div>
<div class="night-total"><span><?=h($ticket[3])?></span><b>48 €</b></div>
<p><?=h($ticket[4])?> · <?=h($ticket[5])?></p>
</div>
<?php endif ?>
</div>
<small><?=h($a['demo'])?></small>
</div>
</article>
<?php endforeach ?>
</section>

<section id="exemplos" class="auto-examples block">
<div class="auto-intro reveal">
<p class="label"><?=h($a['catalogLabel'])?></p>
<h2><?=titlePair($a['catalogTitle'])?></h2>
<p><?=h($a['intro'])?></p>
<a class="visit" href="#tempo" hidden><?=h($a['timeLink'])?> <i class="arrow down"></i></a>
</div>
<div class="auto-flows">
<?php foreach($a['flows'] as $i=>$flow): ?>
<details name="process" <?=$i===1?'open':''?>>
<summary><span>0<?=$i+1?></span><?=h($flow[0])?><i aria-hidden="true"></i></summary>
<div class="flow-body">
<ol>
<?php foreach($a['steps'] as $k=>$step): ?>
<li><strong><?=h($step)?></strong><?=h($flow[$k+1])?></li>
<?php endforeach ?>
</ol>
<a class="visit" href="#registo" data-task="<?=$i?>"><?=h($a['pick'])?> <i class="arrow up"></i></a>
</div>
</details>
<?php endforeach ?>
</div>
</section>
<section class="product block"><p class="label"><?=h($t['example'])?></p><h2><?=titlePair($t['how'])?></h2>
<div class="features"><?php foreach($t['story'] as $i=>$example): ?><div class="reveal">
<div class="flow-art"><img src="/assets/<?=SERVICES[$i]?>-sm.webp" alt="" width="512" height="1024" loading="lazy" decoding="async"></div>
<h3><?=h($t['areas'][$i])?></h3><p><?=h($example)?></p></div><?php endforeach ?></div></section>
<section class="auto-time block" id="tempo" hidden>
<div class="reveal">
<p class="label"><?=h($a['calcLabel'])?></p>
<h2><?=titlePair($a['calcTitle'])?></h2>
<div class="time-controls">
<?php foreach(['times'=>[30,200],'minutes'=>[5,60]] as $id=>[$start,$max]): ?>
<label for="auto-<?=$id?>"><?=h($a[$id])?> <b aria-hidden="true"><?=$start?></b></label>
<input type="range" min="1" max="<?=$max?>" value="<?=$start?>" id="auto-<?=$id?>">
<?php endforeach ?>
</div>
</div>
<div class="time-result reveal">
<p id="manual-time"><?=h($a['hours'])?></p>
<output aria-labelledby="manual-time" for="auto-times auto-minutes" aria-live="polite"></output>
<p><?=h($a['estimate'])?></p>
<a class="pill" href="#registo"><?=h($a['calcCta'])?> <i class="arrow up"></i></a>
</div>
</section>
<section class="block benefits"><p class="label"><?=h($a['processLabel'])?></p><h2 class="reveal"><?=titlePair($a['processTitle'])?></h2>
<div class="features"><?php $b=$t['b'.$svc];foreach([0,2,4] as $i): ?>
<div class="reveal"><small>0<?=1+$i/2?></small><h3><?=h($b[$i])?></h3><p><?=h($b[$i+1])?></p></div>
<?php endforeach ?></div></section>

<?php endif ?>
<section class="block faq"><h2><?=titlePair($t['faq'])?></h2><div><?php foreach(range(0,count($q)-2,2) as $j): ?><details><summary><?=h($q[$j])?></summary><p><?=h($q[$j+1])?></p></details><?php endforeach ?><a class="pill" href="<?=h($primaryHref)?>"><?=h($t['cta'][$svc])?> <i class="arrow<?=$crm?'':' up'?>"></i></a></div></section>
<?php if(!$web&&!$crm): $feed=array_slice(array_filter($posts,fn($p)=>$p['service']===$route),0,1,true);require __DIR__.'/feed.php';endif ?>
