<?php $f=$t['form'];$web=$svc===0;$premium=$t['premium']; ?>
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
<p class="label"><?=h($web?$premium['name']:$t['areas'][$svc])?></p>
<h1><?=titlePair($t['s'.$svc])?></h1>
<p><?=h($description)?></p>
<?php if($web||$crm): ?><div class="lead-actions"><?php endif ?>
<a class="pill" href="#registo"><?=h($t['cta'][$svc])?> <i class="arrow down"></i></a>
<?php if($web): ?><a class="visit" href="#projetos-web"><?=h($premium['see'])?> <i class="arrow down"></i></a><a class="visit" href="#incluido"><?=h($premium['delivery']['anchor'])?> <i class="arrow down"></i></a></div>
<?php elseif($crm): ?><a class="visit" href="#demonstracao"><?=h($crm['see'])?> <i class="arrow down"></i></a>
<a class="visit" href="#funcionalidades"><?=h($crm['features'])?> <i class="arrow down"></i></a></div><?php endif ?>
</div>
<div class="form-wrap"><form id="registo" tabindex="-1" aria-labelledby="form-title" method="post" action="/api/leads" data-error="<?=h($f[8])?>" data-ok="<?=h($f[7])?>" data-pending="<?=h($f[6])?>" data-test="<?=h($f[10])?>">
<?php if($crm): ?><div class="trial-label"><span aria-hidden="true"></span><?=h($crm['trial'])?></div><?php endif ?>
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
<?php endif ?>
<?php foreach(($web?['name','email']:['name','email','company']) as $i=>$field): ?>
<label><?=h($f[$i])?>
<input name="<?=$field?>" type="<?=$field==='email'?'email':'text'?>" autocomplete="<?=$i===2?'organization':$field?>" maxlength="<?=$i===1?254:100?>" <?=$i!==2?'required':''?> <?=$i===0?'minlength="2"':''?>></label>
<?php endforeach ?>
<?php if($web): ?></div><label><?=h($premium['note'])?><textarea name="message" maxlength="1800" rows="2"></textarea></label>
<?php elseif($svc!==1): ?><label><?=h($f[3])?><textarea rows="2" required name="message" minlength="5" maxlength="1800"></textarea></label><?php endif ?>
<div class="permission">
<label for="agree"><input type="checkbox" name="consent" id="agree" required><?=h($f[4])?></label>
<a href="<?=$home?>privacy/" target="_blank" rel="noopener"><?=h($t['privacy'])?></a>
</div>
<button class="pill" type="submit"><?=h($t['cta'][$svc])?> <i class="arrow"></i></button>
<?php if($crm): ?><a class="crm-login" href="https://app.branct.com/"><?=h($crm['login'])?></a><?php endif ?>
<?php if(PREVIEW): ?><small><?=h($f[9])?></small><?php endif ?>
<p role="status" aria-live="polite"></p>
</form></div>
</section>
<?php if($web): require __DIR__.'/websites.php';elseif($crm): require __DIR__.'/crm.php';else: ?>
<section class="block benefits"><h2 class="reveal"><?=h($t['what'])?></h2>
<div class="features"><?php $b=$t['b'.$svc];foreach([0,2,4] as $i): ?>
<div class="reveal"><small>0<?=1+$i/2?></small><h3><?=h($b[$i])?></h3><p><?=h($b[$i+1])?></p></div>
<?php endforeach ?></div></section>

<section class="product block"><p class="label"><?=h($t['example'])?></p><h2><?=titlePair($t['how'])?></h2>
<div class="features"><?php foreach($t['story'] as $i=>$example): ?><div class="reveal">
<div class="flow-art"><img src="/assets/<?=SERVICES[$i]?>-sm.webp" alt="" width="512" height="1024" loading="lazy" decoding="async"></div>
<h3><?=h($t['areas'][$i])?></h3><p><?=h($example)?></p></div><?php endforeach ?></div></section>
<?php endif ?>
<section class="block faq"><h2><?=titlePair($t['faq'])?></h2><div><?php foreach(range(0,count($q)-2,2) as $j): ?><details><summary><?=h($q[$j])?></summary><p><?=h($q[$j+1])?></p></details><?php endforeach ?><a class="pill" href="#registo"><?=h($t['cta'][$svc])?> <i class="arrow up"></i></a></div></section>
<?php if(!$web&&!$crm): $feed=array_slice(array_filter($posts,fn($p)=>$p['service']===$route),0,1,true);require __DIR__.'/feed.php';endif ?>
