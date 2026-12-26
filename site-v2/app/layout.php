<?php
$gaId='';
if(!PREVIEW && $valid && strtolower($_SERVER['HTTP_HOST']??'')==='branct.com'){
    $configured=getenv('BRANCT_GA4_ID');
    // Fail closed on a conflicting override instead of measuring in another property.
    if(in_array($configured,[false,'','G-TBCP0GGPJK'],true))$gaId='G-TBCP0GGPJK';
}
?>
<!doctype html>
<html lang="<?=TAGS[$lang]?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php if($gaId!==''):
// Keep the site's analytics consent separate from advertising destinations attached to the Google tag.
$collect="'self' https://*.google-analytics.com/g/collect";
if(preg_match('/^[0-9]+$/D',getenv('BRANCT_META_PIXEL_ID')?:''))$collect.=' https://www.facebook.com/tr/';
?>
<meta http-equiv="Content-Security-Policy" content="connect-src <?=$collect?>; img-src <?=$collect?> data: blob:; frame-src 'self'">
<?php endif ?>
<title><?=h($title)?> — BRANCT.Tech</title>
<meta name="description" content="<?=h($description)?>">
<meta name="theme-color" content="#071e34">
<link rel="icon" href="/assets/icon.svg">
<?php if($valid): ?>
<link rel="canonical" href="<?=h($url)?>">
<?php foreach(LANGS as $code=>$name): ?>
<link rel="alternate" hreflang="<?=$code?>" href="<?=SITE.linkTo($code,$route)?>">
<?php endforeach ?>
<link rel="alternate" hreflang="x-default" href="<?=SITE.linkTo('en',$route)?>">
<meta name="robots" content="max-image-preview:large">
<meta property="og:locale" content="<?=str_replace('-','_',TAGS[$lang]==='en'?'en-GB':TAGS[$lang])?>">
<?php if($post): ?><meta property="article:published_time" content="<?=h($post['date'])?>"><?php endif ?>
<meta property="og:url" content="<?=h($url)?>"><meta property="og:type" content="<?=$post?'article':'website'?>">
<meta property="og:site_name" content="BRANCT.Tech"><meta property="og:title" content="<?=h($title)?>">
<meta property="og:description" content="<?=h($description)?>"><meta property="og:image" content="<?=SITE.'/assets/'.$image?>.webp">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?=jsonText(['@context'=>'https://schema.org','@graph'=>$schema])?></script>
<?php endif ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/news.woff2">
<?php if($route==='portfolio'||$crm): ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/news-i.woff2">
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/manrope-latin.woff2">
<?php endif ?>
<link rel="stylesheet" href="/assets/styles.css?v=9">
<link rel="stylesheet" href="/assets/portfolio.css?v=4">
<script src="/assets/app.js?v=10" defer></script>
<?php if($svc===0): ?><link rel="stylesheet" href="/assets/websites.css?v=3"><?php endif ?>
<?php if($project||$svc===0): ?><script src="/assets/story.js?v=3" defer></script><?php endif ?>
<?php if($crm): ?><link rel="stylesheet" href="/assets/crm.css?v=4"><script src="/assets/crm.js?v=1" defer></script><?php endif ?>
</head>
<body class="<?=$route===''?'front':($svc!==false?'campaign':'reader')?>" data-page="<?=h($route?:'home')?>" data-lang="<?=$lang?>" data-preview="<?=PREVIEW?'1':'0'?>" data-pixel="<?=PREVIEW?'':h(getenv('BRANCT_META_PIXEL_ID')?:'')?>" data-ga="<?=h($gaId)?>" data-service="<?=h($post['service']??($svc===false?'general':$route))?>">
<a class="skip" href="#main"><?=h($t['skip'])?></a>
<?php
$primaryHref=$crm?'https://app.branct.com/signup?trial=true&lang='.($lang==='pt'?'pt-PT':$lang):($svc!==false?'#registo':'#contacto');
?>
<header>
<a class="brand" href="<?=$home?>" aria-label="BRANCT.Tech · <?=h($t['home'])?>">BRANCT<span>.Tech</span></a>
<button id="menu" class="pill" aria-controls="links" aria-expanded="false"><?=h($t['menu'])?> <span></span></button>
<nav id="links" aria-label="<?=h($t['menu'])?>">
<details class="services-menu">
<summary><?=h($t['nav'][0])?></summary>
<div>
<?php foreach(SERVICES as $i=>$service): ?>
<a href="<?=$home.$service?>/" <?=$route===$service?'aria-current="page"':''?>>
<span><?=h($i===0?$t['premium']['name']:$t['areas'][$i])?></span><i class="arrow" aria-hidden="true"></i>
</a>
<?php endforeach ?>
</div>
</details>
<?php foreach([1=>'portfolio/',2=>'#processo',3=>'blog/'] as $i=>$section): ?>
<a href="<?=$home.$section?>" <?=$section==='portfolio/'&&$route==='portfolio'?'aria-current="page"':''?>><?=h($t['nav'][$i])?></a>
<?php endforeach ?>
<a class="pill" href="<?=h($primaryHref)?>"><?=h($svc!==false?$t['cta'][$svc]:$t['nav'][4])?> <i class="arrow"></i></a>
</nav>
<details class="lang"><summary aria-label="<?=strtoupper($lang).' · '.h($t['lang']).' · '.LANGS[$lang]?>"><?=strtoupper($lang)?></summary>
<div><?php foreach(LANGS as $code=>$name): ?>
<a lang="<?=TAGS[$code]?>" hreflang="<?=$code?>" href="<?=linkTo($code,$valid?$route:'')?>?choose=1" <?=$code===$lang?'aria-current="true"':''?>><?=$name?></a>
<?php endforeach ?>
<a href="<?=linkTo($lang,$valid?$route:'')?>?choose=auto"><?= ['pt'=>'Automático','it'=>'Automatico','hr'=>'Automatski','en'=>'Automatic'][$lang] ?></a>
</div></details>
</header>
<main id="main">
<?php
if($route==='')require __DIR__.'/home.php';
elseif($svc!==false)require __DIR__.'/service.php';
elseif($route==='portfolio') require __DIR__.'/work.php';
elseif($project) require __DIR__.'/project.php';
else require __DIR__.'/reader.php';
?>
</main>
<?php $contact=$t['enquiry']; $fields=$t['form']; ?>
<footer id="contacto">
<div class="footbg"></div>
<div class="contact-grid">
<div class="contact-copy reveal"><p class="label"><?=h($t['contact'])?></p>
<h2 id="contact-title"><?=titlePair($crm['closing']??($svc===0?$t['premium']['closing']:($svc===2?$t['automation']['closing']:$t['closing'])))?></h2>
<p><?=h($contact['intro'])?></p>
<div class="contact-actions">
<button type="button" class="pill edi-open" aria-haspopup="dialog">
<span class="edi-mark" aria-hidden="true"><svg viewBox="0 0 32 32" width="25" height="25" fill="currentColor"><path d="M14 4Q15.5 15 26 16Q15.5 17 14 29Q12.5 17 2 16Q12.5 15 14 4ZM25 1Q25.6 6 31 7Q25.6 8 25 13Q24.3 8 19 7Q24.3 6 25 1Z"/></svg></span>
<span><?=h($contact['edi'])?><span class="edi-note"><?=h($contact['soon'])?></span></span><i class="arrow" aria-hidden="true"></i></button>
<?php if($svc!==false): ?><a class="visit" href="<?=h($primaryHref)?>"><?=h($t['cta'][$svc])?> <i class="arrow<?=$crm?'':' up'?>"></i></a><?php endif ?>
</div></div>
<form id="contact-form" method="post" action="/api/leads" aria-labelledby="contact-title" data-error="<?=h($contact['error'])?>" data-ok="<?=h($fields[7])?>" data-pending="<?=h($fields[6])?>" data-test="<?=h($fields[10])?>">
<input type="hidden" name="intent" value="contact">
<input type="hidden" name="locale" value="<?=$lang?>">
<input type="text" name="website_url" tabindex="-1" hidden autocomplete="off">
<fieldset><legend><?=h($contact['topic'])?></legend><div class="contact-topics">
<?php foreach(SERVICES as $i=>$item): ?>
<label><input type="radio" name="service" value="<?=$item?>" required <?=$svc===$i?'checked':''?>><span><?=h($t['areas'][$i])?></span></label>
<?php endforeach ?></div></fieldset>
<div class="contact-fields">
<label><?=h($fields[0])?><input name="name" autocomplete="name" minlength="2" maxlength="100" required></label>
<label><?=h($fields[1])?><input type="email" name="email" autocomplete="email" maxlength="254" required></label>
</div>
<label><?=h($contact['message'])?><textarea name="message" rows="3" minlength="5" maxlength="1800" required placeholder="<?=h($contact['hint'])?>"></textarea></label>
<div class="permission"><label for="contact-agree"><input id="contact-agree" type="checkbox" name="consent" required><?=h($fields[4])?></label>
<a href="<?=$home?>privacy/" target="_blank" rel="noopener"><?=h($t['privacy'])?></a></div>
<button class="pill" type="submit"><?=h($contact['send'])?> <i class="arrow" aria-hidden="true"></i></button>
<?php if(PREVIEW): ?><p class="contact-preview"><?=h($fields[9])?></p><?php endif ?>
<p role="status" aria-live="polite"></p>
</form></div>
<div class="footlinks"><?php foreach(SERVICES as $i=>$item): ?><a href="<?=$home.$item?>/"><?=h($t['areas'][$i])?></a><?php endforeach ?>
<a href="<?=$home?>portfolio/"><?=h($t['nav'][1])?></a><a href="<?=$home?>blog/">Blog</a><a href="<?=$home?>privacy/"><?=h($t['privacy'])?></a><button type="button" class="preferences"><?=h($t['pref'])?></button></div>
<div class="office">
<div><strong><?=h($t['office']['location'])?></strong>
<address lang="pt-PT"><?=h($address['addressLocality'].', '.$address['addressRegion'])?>, Portugal</address></div>
<div><strong><?=h($t['office']['online'])?></strong>
<p><?=h($t['office']['days'])?> · <time><?=h($hours['opens'])?></time>–<time><?=h($hours['closes'])?></time><br>
<?=h($t['office']['zone'])?></p></div>
</div>
<div class="footline row"><a class="brand" href="<?=$home?>">BRANCT<span>.Tech</span></a>
<span>© <?=date('Y')?> <?=h(BRAND)?></span>
<a class="round" href="#main" aria-label="<?=h($t['top'])?>"><i class="arrow up"></i></a></div>
</footer>
<?php if($valid && defined('BRANCT_EDI_PREVIEW') && PREVIEW):
  $chat=$t['edi'];
  $context=explode('/',$route)[0]?:'home';
  $hello=$chat['welcome'][$context]??$chat['welcome']['home'];
?>
<div data-chat-root hidden <?=defined('BRANCT_EDI_PORTRAIT')?'data-portrait':''?>>
<button type="button" data-chat-open aria-label="<?=h($contact['edi'])?>" aria-controls="edi-panel" aria-expanded="false" aria-haspopup="dialog">
  <span class="edi-orb" aria-hidden="true"></span><span>Edi</span>
</button>
<dialog id="edi-panel" data-chat-dialog aria-labelledby="edi-name" aria-describedby="edi-demo">
 <div class="edi-top">
  <span class="edi-orb" aria-hidden="true"></span>
  <div><h2 id="edi-name">Edi</h2><span><?=h($chat['role'])?></span></div>
  <button type="button" data-edi-close aria-label="<?=h($t['consent'][3])?>" autofocus>×</button>
 </div>
 <div class="edi-scroll">
  <p id="edi-demo"><?=h($chat['demo'])?></p>
  <div role="log" aria-live="polite" aria-relevant="additions" tabindex="0" aria-label="<?=h($contact['edi'])?>"></div>
  <p class="edi-hello"><?=h($hello)?></p>
  <div class="edi-suggest"><?php foreach($t['areas'] as $i=>$area): ?>
   <button type="button" data-service="<?=SERVICES[$i]?>"><?=h($area)?></button>
  <?php endforeach ?></div>
  <label class="edi-permit"><input type="checkbox" data-edi-allow><span><?=h($chat['privacy'])?> <a href="<?=$home?>privacy/" target="_blank" rel="noopener"><?=h($t['privacy'])?></a></span></label>
 </div>
 <div class="edi-bottom">
  <p role="status" aria-live="polite" data-busy="<?=h($chat['busy'])?>" data-pending="<?=h($chat['pending'])?>" data-limit="<?=h($chat['limit'])?>" data-offline="<?=h($chat['offline'])?>"></p>
  <button type="button" data-edi-read hidden><?=h($chat['check'])?></button>
  <div class="edi-input">
   <textarea rows="1" data-chat-input maxlength="600" placeholder="<?=h($chat['input'])?>" aria-label="<?=h($chat['input'])?>"></textarea>
   <button type="button" data-edi-send aria-label="<?=h($chat['send'])?>" disabled><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20V4m-7 7 7-7 7 7"/></svg></button>
  </div>
  <div class="edi-options">
   <button type="button" data-edi-human data-prompt="<?=h($chat['summary'])?>"><?=h($chat['handoff'])?></button>
   <button type="button" data-edi-faq><?=h($chat['faq'])?></button>
   <button type="button" data-edi-clear data-prompt="<?=h($chat['confirm'])?>" hidden><?=h($chat['clear'])?></button>
  </div>
 </div>
</dialog>
</div>
<?php endif ?>
<dialog id="edi-info" aria-labelledby="edi-title" aria-describedby="edi-state">
<button type="button" class="close" aria-label="<?=h($t['consent'][3])?>" autofocus>×</button>
<h2 id="edi-title"><?=h($contact['assistant'])?></h2>
<p id="edi-state"><?=h($contact['offline'])?></p>
<?php foreach(SERVICES as $i=>$item): ?>
<details><summary><?=h($t['areas'][$i])?></summary>
<p><strong><?=h($t['q'.$i][0])?></strong></p><p><?=h($t['q'.$i][1])?></p>
<a href="<?=$home.$item?>/" class="visit"><?=h($contact['more'])?> <i class="arrow" aria-hidden="true"></i></a></details>
<?php endforeach ?>
<button type="button" class="pill edi-contact"><?=h($contact['team'])?> <i class="arrow down" aria-hidden="true"></i></button>
</dialog>
<aside id="consent" hidden aria-label="<?=h($t['pref'])?>">
<button class="dismiss" aria-label="<?=h($t['consent'][3])?>">×</button>
<p><?=h($t['consent'][0])?> <a href="<?=$home?>privacy/"><?=h($t['privacy'])?></a></p>
<div><button data-consent="no"><?=h($t['consent'][1])?></button><button data-consent="yes"><?=h($t['consent'][2])?></button></div></aside>
</body></html>
