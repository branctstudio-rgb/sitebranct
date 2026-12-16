<?php if($route==='blog'): ?>
<div class="block blog-title"><p class="label">Blog</p><h1><?=titlePair($t['blog'])?></h1><p><?=h($description)?></p></div>
<?php $feed=$posts;require __DIR__.'/feed.php';
elseif($post): $topic=array_search($post['service'],SERVICES); ?>
<article class="entry">
<a href="<?=$home?>blog/" class="visit"><i class="arrow left"></i> Blog</a>
<p class="label"><?=h($t['areas'][$topic])?> &nbsp; · &nbsp; <?=h($t['author'])?> &nbsp; · &nbsp; <time datetime="<?=h($post['date'])?>"><?=date('d.m.Y',strtotime($post['date']))?></time></p>
<h1><?=h($title)?></h1>
<p class="lead"><?=h($article['summary'])?></p>
<?=picture($image,'',false,'min(850px,95vw)')?>
<?php foreach($article['sections'] as [$subtitle,$body]): ?><h2><?=h($subtitle)?></h2><p><?=nl2br(h($body))?></p><?php endforeach ?>
<a class="pill" href="<?=$home.$image?>/"><?=h($t['areas'][$topic])?> <i class="arrow"></i></a>
</article>
<?php $feed=array_slice(array_diff_key($posts,[$route=>true]),0,3,true);require __DIR__.'/feed.php';
elseif($route==='privacy'): ?>
<article class="entry"><h1><?=h($title)?></h1><p><?=h($t['policy'][0])?></p><p><?=h($t['policy'][1])?> <a href="mailto:contacto@branct.com">contacto@branct.com</a>.</p>
<button class="pill preferences"><?=h($t['pref'])?></button></article>
<?php else: ?><div class="entry"><h1>404</h1><p><?=h($title)?></p><a class="pill" href="<?=$home?>"><?=h($t['home'])?></a></div><?php endif ?>
