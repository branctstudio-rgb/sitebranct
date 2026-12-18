<!doctype html>
<html lang="<?=TAGS[$lang]?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=h($title)?> — BRANCT.Tech</title>
<meta name="description" content="<?=h($description)?>">
<meta name="theme-color" content="#071e34">
<link rel="icon" href="/assets/icon.svg">
<?php if($valid): ?>
<link rel="canonical" href="<?=h($url)?>">
<?php foreach(LANGS as $code=>$name): ?>
<link rel="alternate" hreflang="<?=$code?>" href="<?=SITE.linkTo($code,$route)?>">
<?php endforeach ?>
<link rel="alternate" hreflang="x-default" href="<?=SITE.($route?'/'.$route:'')?>/">
<meta property="og:url" content="<?=h($url)?>"><meta property="og:type" content="<?=$post?'article':'website'?>">
<meta property="og:site_name" content="BRANCT.Tech"><meta property="og:title" content="<?=h($title)?>">
<meta property="og:description" content="<?=h($description)?>"><meta property="og:image" content="<?=SITE.'/assets/'.$image?>.webp">
<meta name="twitter:card" content="summary_large_image">
<script type="application/ld+json"><?=jsonText(['@context'=>'https://schema.org','@graph'=>$schema])?></script>
<?php endif ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/news.woff2">
<?php if($route==='portfolio'): ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/news-i.woff2">
<link rel="preload" as="font" type="font/woff2" crossorigin href="/assets/manrope-latin.woff2">
<?php endif ?>
<link rel="stylesheet" href="/assets/styles.css?v=5">
<link rel="stylesheet" href="/assets/portfolio.css?v=4">
<script src="/assets/app.js?v=6" defer></script>
<?php if($svc===0): ?><link rel="stylesheet" href="/assets/websites.css?v=2"><?php endif ?>
<?php if($project||$svc===0): ?><script src="/assets/story.js?v=3" defer></script><?php endif ?>
<?php if($crm): ?><link rel="stylesheet" href="/assets/crm.css?v=2"><script src="/assets/crm.js?v=1" defer></script><?php endif ?>
</head>
<body class="<?=$route===''?'front':($svc!==false?'campaign':'reader')?>" data-page="<?=h($route?:'home')?>" data-lang="<?=$lang?>" data-preview="<?=PREVIEW?'1':'0'?>" data-pixel="<?=PREVIEW?'':h(getenv('BRANCT_META_PIXEL_ID')?:'')?>" data-ga="<?=PREVIEW?'':h(getenv('BRANCT_GA4_ID')?:'')?>">
<a class="skip" href="#main"><?=h($t['skip'])?></a>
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
<a class="pill" href="<?=$svc!==false?'#registo':'#contacto'?>"><?=h($svc===0||$crm?$t['cta'][$svc]:$t['nav'][4])?> <i class="arrow"></i></a>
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
<footer id="contacto">
<div class="footbg"></div>
<div class="reveal"><p class="label"><?=h($t['contact'])?></p><h2><?=titlePair($crm['closing']??($svc===0?$t['premium']['closing']:$t['closing']))?></h2>
<?php if($svc===0||$crm): ?><a class="pill" href="#registo"><?=h($t['cta'][$svc])?> <i class="arrow up"></i></a><a href="mailto:contacto@branct.com" class="lead-mail">contacto@branct.com</a>
<?php else: ?><a class="pill" href="mailto:contacto@branct.com">contacto@branct.com <i class="arrow"></i></a><?php endif ?></div>
<div class="footlinks"><?php foreach(SERVICES as $i=>$item): ?><a href="<?=$home.$item?>/"><?=h($t['areas'][$i])?></a><?php endforeach ?>
<a href="<?=$home?>portfolio/"><?=h($t['nav'][1])?></a><a href="<?=$home?>blog/">Blog</a><a href="<?=$home?>privacy/"><?=h($t['privacy'])?></a><button type="button" class="preferences"><?=h($t['pref'])?></button></div>
<div class="footline row"><a class="brand" href="<?=$home?>">BRANCT<span>.Tech</span></a><span>Guimarães, Portugal &nbsp; · &nbsp; © <?=date('Y')?></span><a class="round" href="#main" aria-label="<?=h($t['top'])?>"><i class="arrow up"></i></a></div>
</footer>
<aside id="consent" hidden aria-label="<?=h($t['pref'])?>">
<button class="dismiss" aria-label="<?=h($t['consent'][3])?>">×</button>
<p><?=h($t['consent'][0])?> <a href="<?=$home?>privacy/"><?=h($t['privacy'])?></a></p>
<div><button data-consent="no"><?=h($t['consent'][1])?></button><button data-consent="yes"><?=h($t['consent'][2])?></button></div></aside>
</body></html>
