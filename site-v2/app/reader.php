<?php if($isJournal):
$ui=$t['journal'];
$listing=$route==='blog';
$feature=$post??reset($posts);
$storyText=$feature['translations'][$lang];
$target=$listing?linkTo($lang,array_key_first($posts)):$url;
$topic=array_search($feature['service'],SERVICES,true);
$accent=$storyText['accent']??'';
$headline=$storyText['title'];
if($accent!=='' && str_ends_with($headline,$accent)){
    $headline=titlePair([rtrim(substr($headline,0,-strlen($accent))),$accent]);
}else $headline=h($headline);
?>
<?php if(!$listing): ?><article class="story-page"><div class="read-progress" aria-hidden="true"></div><?php endif ?>
<div class="journal-hero <?=isset($feature['cover'])?'has-cover':''?>">
<div class="journal-copy">
<?php if($listing): ?>
<div class="journal-kicker"><h1><?=h($ui['blog'])?></h1><span><?=h($ui['featured'])?></span></div>
<h2 class="journal-title"><a href="<?=$target?>"><?=$headline?></a></h2>
<?php else: ?>
<a class="journal-back" href="<?=$home?>blog/"><i class="arrow left" aria-hidden="true"></i><?=h($ui['back'])?></a>
<h1 class="journal-title"><?=$headline?></h1>
<?php endif ?>
<p><?=h($storyText['summary'])?></p>
<div class="journal-actions">
<?php if($listing): ?><a class="pill" href="<?=$target?>"><?=h($ui['read'])?> <i aria-hidden="true" class="arrow"></i></a><?php endif ?>
<div class="journal-meta">
<?php if(!$listing): ?><span><?=h($t['author'])?></span><span><?=h($t['areas'][$topic])?></span><?php endif ?>
<time datetime="<?=$feature['date']?>"><?=date('d.m.Y',strtotime($feature['date']))?></time>
<span><svg aria-hidden="true" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 5v7l4 2"/></svg><?=readMinutes($storyText)?> min</span>
</div></div></div>
<div class="journal-art">
<img src="/assets/<?=h(postCover($feature))?>.webp" alt="<?=h($storyText['alt']??'')?>" fetchpriority="high" decoding="async">
</div></div>
<div class="blog-title consent-slot"></div>
<?php if($listing):
$feed=array_slice($posts,1,null,true);
$topics=array_column($feed,'service');
?>
<div class="archive-top">
<h2><?=h($ui['more'])?></h2>
<div class="topics" role="group" aria-label="<?=h($ui['filter'])?>" hidden>
<button type="button" data-filter="all" aria-pressed="true"><?=h($ui['all'])?></button>
<?php foreach(SERVICES as $i=>$type): if(!in_array($type,$topics,true))continue; ?>
<button type="button" data-filter="<?=$type?>" aria-pressed="false"><?=h($t['areas'][$i])?></button>
<?php endforeach ?>
</div></div>
<?php require __DIR__.'/feed.php';
else: ?>
<div class="reading">
<aside class="outline">
<h2 class="label"><?=h($ui['contents'])?></h2>
<ol><?php foreach($article['sections'] as $k=>$section): ?>
<li><a href="#s<?=$k+1?>"><?=h($section[0])?></a></li>
<?php endforeach ?></ol>
<button hidden type="button" class="copy-link" data-copy data-done="<?=h($ui['linked'])?>" data-failed="<?=h($ui['select'])?>">
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="m9 15 6-6m-2-2 2-2a4.25 4.25 0 1 1 6 6l-4 4a4.25 4.25 0 0 1-6 0M11 17l-2 2a4.25 4.25 0 1 1-6-6l4-4a4.25 4.25 0 0 1 6 0"/></svg>
<span aria-live="polite"><?=h($ui['link'])?></span></button>
</aside>
<div class="reading-body">
<?php if(isset($article['intro'])): ?><p class="answer"><?=h($article['intro'])?></p><?php endif ?>
<?php foreach($article['sections'] as $k=>$section): ?>
<section class="reading-section" id="s<?=$k+1?>">
<h2><?=h($section[0])?></h2>
<?php foreach(explode("\n\n",$section[1]) as $paragraph): ?><p><?=nl2br(h($paragraph))?></p><?php endforeach ?>
<?php if(isset($section[2])): ?>
<div class="message-sample">
<blockquote><?=h($section[2])?></blockquote>
<button type="button" hidden data-copy data-done="<?=h($ui['copied'])?>" data-failed="<?=h($ui['select'])?>">
<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M5 16a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2"/></svg>
<span aria-live="polite"><?=h($ui['copy'])?></span></button>
</div>
<?php endif ?>
</section>
<?php endforeach ?>
<?php if(!empty($post['sources'])): ?>
<div class="references"><h2 class="label"><?=h($ui['sources'])?></h2>
<?php foreach($post['sources'] as $key): ?><a href="<?=h(sourceLinks($lang)[$key])?>"><?=h($ui[$key])?> <i class="arrow" aria-hidden="true"></i></a><?php endforeach ?>
</div>
<?php endif ?>
<div class="read-cta">
<a class="pill" href="<?=$home.$post['service']?>/"><?=h($article['cta']??$t['areas'][$topic])?> <i class="arrow" aria-hidden="true"></i></a>
<?php if(isset($post['related'],$posts[$post['related']])): ?>
<a class="read-next" href="<?=linkTo($lang,$post['related'])?>"><?=h($posts[$post['related']]['translations'][$lang]['title'])?> <i class="arrow" aria-hidden="true"></i></a>
<?php endif ?>
</div></div></div>
</article>
<?php $feed=array_slice(array_diff_key($posts,[$route=>true]),0,3,true);require __DIR__.'/feed.php';
endif;
elseif($route==='privacy'): ?>
<article class="entry"><h1><?=h($title)?></h1><p><?=h($t['policy'][0])?></p><p><?=h($t['policy'][1])?> <a href="mailto:contacto@branct.com">contacto@branct.com</a>.</p>
<button class="pill preferences"><?=h($t['pref'])?></button></article>
<?php else: ?><div class="entry"><h1>404</h1><p><?=h($title)?></p><a class="pill" href="<?=$home?>"><?=h($t['home'])?></a></div><?php endif ?>
