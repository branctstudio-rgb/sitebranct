<?php
declare(strict_types=1);
const ROOT=__DIR__.'/..';
ini_set('display_errors','0');
const LANGS=['pt'=>'Português','it'=>'Italiano','hr'=>'Hrvatski','en'=>'English'];
const TAGS=['pt'=>'pt-PT','it'=>'it-IT','hr'=>'hr-HR','en'=>'en'];
const SERVICES=['websites','crm','automacao'];
const SITE='https://branct.com';
const BRAND='BRANCT.Tech';
const PREVIEW=PHP_SAPI==='cli-server';
date_default_timezone_set('Europe/Lisbon');
$path=explode('?',$_SERVER['REQUEST_URI'],2)[0] ?: '/';
if(PREVIEW && preg_match('~^/assets/[a-zA-Z0-9._-]+\.(css|js|png|webp|woff2|svg|txt)$~D',$path) && is_file(__DIR__.$path))return false;
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header('Cache-Control: private, no-store');
if(PREVIEW)header('X-Robots-Tag: noindex, nofollow');
function h($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function data($name){return json_decode(file_get_contents(ROOT.'/content/'.$name.'.json'),true,64,JSON_THROW_ON_ERROR);}
function linkTo(string $l,string $route=''):string{return '/'.$l.'/'.($route!==''?$route.'/':'');}
function param(string $key):string{return is_string($_GET[$key]??null)?$_GET[$key]:'';}
function redirectTo(string $url,int $code=302):never{
    $q=array_intersect_key($_GET,array_flip(['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id','gclid','fbclid','ref']));
    $q=http_build_query(array_filter($q,'is_string'));
    [$url,$hash]=array_pad(explode('#',$url,2),2,'');
    header('Location: '.$url.($q?'?'.$q:'').($hash?'#'.$hash:''),true,$code);exit;
}
function jsonText($v){return json_encode($v,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
function titlePair($pair){return h($pair[0]).' <em>'.h($pair[1]).'</em>';}
function picture($id,$alt='',$lazy=true,$sizes='100vw'){
    $s='/assets/'.h($id);
    // The small service illustrations have a different composition from the editorial photos.
    $responsive='';
    if(!in_array($id,SERVICES,true)){
        $w=match($id){'abertura'=>1672,'kb','arbor'=>1360,default=>1024};
        $responsive=' srcset="'.$s.'-sm.webp 640w, '.$s.'.webp '.$w.'w" sizes="'.h($sizes).'"';
    }
    return '<img src="'.$s.'.webp"'.$responsive.' alt="'.h($alt).'" '.($lazy?'loading="lazy"':'fetchpriority="high"').' decoding="async">';
}
if($path==='/api/leads'){require ROOT.'/app/api.php';exit;}
if($path==='/robots.txt'){header('Content-Type: text/plain');echo PREVIEW?"User-agent: *\nDisallow: /":"User-agent: *\nAllow: /\nDisallow: /api/\nSitemap: ".SITE."/sitemap.xml\n";exit;}
function readMinutes(array $item):int{
    $plain=$item['summary'].' '.($item['intro']??'');
    foreach($item['sections'] as $section)$plain.=' '.implode(' ',$section);
    return max(1,(int)ceil(count(preg_split('/\s+/u',trim($plain)))/200));
}
function postCover(array $record):string{return $record['cover']??($record['service'].'-sm');}
function sourceLinks(string $lang):array{
    return ['gmail'=>'https://support.google.com/mail/answer/25922?hl='.$lang,
            'hours'=>'https://support.google.com/business/answer/6303076?hl='.$lang];
}
$posts=[];
foreach(glob(ROOT.'/content/posts/*.json') as $file){
    $name=basename($file,'.json');
    $content=data('posts/'.$name);
    $entries=isset($content['translations'])?[$name=>$content]:$content;
    foreach($entries as $slug=>$entry){
        if(!preg_match('/^[a-z0-9-]+$/D',$slug))continue;
        if($entry['status']==='published' && $entry['date']<=date('Y-m-d'))$posts['blog/'.$slug]=$entry;
    }
}
uasort($posts,fn($a,$b)=>strcmp($b['date'],$a['date']));
$works=data('work');
$workRoutes=array_map(fn($w)=>'portfolio/'.$w['slug'],$works);
$routes=['',...SERVICES,'blog','privacy','portfolio',...$workRoutes,...array_keys($posts)];
function cover(array $work,string $type,string $alt='',bool $lazy=false):string{
    [$w,$h,$sizes]=match($type){
        'pair'=>[1440,900,'(max-width:860px) 90vw,44vw'],
        'deskonly'=>[1920,1140,'(max-width:860px) 100vw,57vw'],
        'phoneonly'=>[1000,1060,'(max-width:860px) 90vw,42vw']
    };
    $src='/assets/'.h($work['image']).'-'.$type;
    return '<img src="'.$src.'.webp" srcset="'.$src.'-sm.webp 640w, '.$src.'.webp '.$w.'w" sizes="'.$sizes.'" alt="'.h($alt).'" width="'.$w.'" height="'.$h.'" '.($lazy?'loading="lazy"':'loading="eager"').' decoding="async">';
}
if($path==='/sitemap.xml'){
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach(LANGS as $code=>$name)foreach($routes as $r){
        $updated=$r==='blog'?($posts[array_key_first($posts)]['date']??null):($posts[$r]['date']??null);
        echo '<url><loc>'.SITE.linkTo($code,$r).'</loc>'.($updated?'<lastmod>'.$updated.'</lastmod>':'').'</url>';
    }
    echo '</urlset>';exit;
}
$segments=explode('/',trim($path,'/'));
$explicit=isset(LANGS[$segments[0]]);
$country=strtoupper($_SERVER['GEOIP_COUNTRY_CODE']??getenv('GEOIP_COUNTRY_CODE')?:'');
if(PREVIEW && param('country')!=='')$country=strtoupper(param('country'));
$geo=match($country){'IT'=>'it','PT','BR'=>'pt','HR'=>'hr',default=>'en'};
$manual=$_COOKIE['branct_lang']??'';
$lang=$explicit?array_shift($segments):(is_string($manual)&&isset(LANGS[$manual])?$manual:$geo);
$route=implode('/',$segments);
$legacy=['index.php'=>'','index.html'=>'','website'=>'websites','website-premium.html'=>'websites','landing-page.html'=>'websites','crm-gestao.html'=>'crm','automacao-ia.html'=>'automacao','blog.html'=>'blog','portfolio.html'=>'portfolio','politica-privacidade.html'=>'privacy','servicos.html'=>'','contactos.html'=>'','processo.html'=>''];
$anchor=['servicos.html'=>'#servicos','contactos.html'=>'#contacto','processo.html'=>'#processo'][$route]??'';
$route=$legacy[$route]??$route;
$valid=in_array($route,$routes,true);
if($valid && param('choose')==='auto'){
    setcookie('branct_lang','',['expires'=>1,'path'=>'/','samesite'=>'Lax','secure'=>!PREVIEW,'httponly'=>true]);
    redirectTo(linkTo($geo,$route));
}
if($valid && param('choose')==='1' && $explicit){
    setcookie('branct_lang',$lang,['expires'=>time()+15552000,'path'=>'/','samesite'=>'Lax','secure'=>!PREVIEW,'httponly'=>true]);
    redirectTo(linkTo($lang,$route));
}
if($valid && (!$explicit||$path!==linkTo($lang,$route)))redirectTo(linkTo($lang,$route).$anchor,$explicit?301:302);
if(!$valid){http_response_code(404);$route='404';}
$t=data($lang);
$home=linkTo($lang);
$port=data('portfolio-'.$lang);
$idxWork=array_search($route,$workRoutes,true);
$project=$idxWork===false?null:$works[$idxWork];
$story=$project?$port[$project['image']]:null;
$url=SITE.linkTo($lang,$route);
$svc=array_search($route,SERVICES,true);
$crm=$svc===1?data('crm-'.$lang):null;
$post=$posts[$route]??null;
$article=$post['translations'][$lang]??null;
$title=$t['title'];$description=$t['homeDescription'];$image='abertura';
if($svc!==false){$title=$t['seo'][$svc];$description=$t['desc'][$svc];$image=$route;}
if($article){$title=$article['seo']??$article['title'];$description=$article['summary'];$image=postCover($post);}
if($route==='blog'){$title=$t['blogTitle'];$description=$t['blogDesc'];if($posts)$image=postCover(reset($posts));}
if($route==='portfolio'){$title=$t['nav'][1].' · '.implode(' ',$t['works']);$description=$port['intro'];$image=$works[0]['image'].'-pair';}
if($project){$title=$project['name'].' · '.$t['nav'][1];$description=$story['heading'].' '.$story['challenge'];$image=$project['image'].'-pair';}
if($route==='privacy'){$title=$t['privacyTitle'];$description=$t['policy'][0];}
if(!$valid)$title=$t['missing'];
$address=['@type'=>'PostalAddress','addressLocality'=>'Rio Tinto','addressRegion'=>'Porto','addressCountry'=>'PT'];
$hours=['@type'=>'OpeningHoursSpecification','opens'=>'08:00','closes'=>'18:00',
    'dayOfWeek'=>['Monday','Tuesday','Wednesday','Thursday','Friday'],'description'=>$t['office']['zone']];
$org=['@type'=>'Organization','@id'=>SITE.'/#brand','name'=>BRAND,'alternateName'=>'Branct Tech',
    'url'=>SITE.'/','email'=>'contacto@branct.com','address'=>$address,
    'contactPoint'=>['@type'=>'ContactPoint','contactType'=>'sales','url'=>SITE.$home.'#contacto',
        'description'=>$t['office']['online'],'hoursAvailable'=>$hours]];
if($route===''){
    $org['description']=$description;
    $org['hasOfferCatalog']=['@type'=>'OfferCatalog','name'=>$t['nav'][0],
        'itemListElement'=>array_map(fn($i)=>['@type'=>'Offer','url'=>SITE.linkTo($lang,SERVICES[$i]),
            'itemOffered'=>['@type'=>'Service','name'=>$t['areas'][$i],
                'description'=>$t['seo'][$i]]],array_keys(SERVICES))];
}
$schema=[$org,['@type'=>'WebSite','url'=>SITE.'/','@id'=>SITE.'/#site','name'=>BRAND,'publisher'=>['@id'=>$org['@id']],'inLanguage'=>array_values(TAGS)]];
$entity=['@type'=>$article?'BlogPosting':($route==='blog'?'Blog':'WebPage'),'url'=>$url,'name'=>$title,'description'=>$description,'image'=>SITE.'/assets/'.$image.'.webp','inLanguage'=>TAGS[$lang],'isPartOf'=>['@id'=>SITE.'/#site']];
if($route==='')$entity['about']=['@id'=>$org['@id']];
$isJournal=$post||$route==='blog';
$blogId=SITE.$home.'blog/#journal';
if($route==='blog'){
    $entity['@id']=$blogId;
    $entity['publisher']=['@id'=>$org['@id']];
    $entity['blogPost']=[];
    foreach($posts as $pathKey=>$entry){
        $entity['blogPost'][]=['@id'=>SITE.linkTo($lang,$pathKey).'#article','@type'=>'BlogPosting',
            'url'=>SITE.linkTo($lang,$pathKey),'headline'=>$entry['translations'][$lang]['title'],
            'image'=>SITE.'/assets/'.postCover($entry).'.webp','description'=>$entry['translations'][$lang]['summary'],
            'datePublished'=>$entry['date'],'inLanguage'=>TAGS[$lang],'author'=>['@id'=>$org['@id']]];
    }
}
if($post){
    $entity['isPartOf']=['@type'=>'Blog','@id'=>$blogId,'url'=>SITE.$home.'blog/','name'=>$t['blogTitle']];
    $entity+=['@id'=>$url.'#article','datePublished'=>$post['date'],'headline'=>$article['title'],
        'articleSection'=>$t['areas'][array_search($post['service'],SERVICES,true)],
        'timeRequired'=>'PT'.readMinutes($article).'M',
        'author'=>['@id'=>$org['@id']],'publisher'=>['@id'=>$org['@id']],'mainEntityOfPage'=>$url];
    if(isset($post['sources']))$entity['citation']=array_values(array_intersect_key(sourceLinks($lang),array_flip($post['sources'])));
}
if($svc!==false){
    $entity['mainEntity']=['@type'=>'Service','name'=>$t['areas'][$svc],'serviceType'=>$title,'provider'=>['@id'=>$org['@id']],'description'=>$description];
    if($crm){
        $entity['mainEntity']=['@type'=>'SoftwareApplication','name'=>'Branct CRM','applicationCategory'=>'BusinessApplication','operatingSystem'=>'Web','url'=>'https://app.branct.com/','featureList'=>array_values(array_column($crm['modules'],0)),'description'=>$description,'publisher'=>['@id'=>$org['@id']]];
    }
    $q=$t['q'.$svc];
    $schema[]=['@type'=>'FAQPage','mainEntity'=>array_map(fn($i)=>['@type'=>'Question','name'=>$q[$i],'acceptedAnswer'=>['@type'=>'Answer','text'=>$q[$i+1]]],range(0,count($q)-2,2))];
}
if($route==='portfolio'){
    $entity['@type']='CollectionPage';
    $entity['mainEntity']=['@type'=>'ItemList','itemListElement'=>array_map(fn($i)=>['@type'=>'ListItem','position'=>$i+1,'name'=>$works[$i]['name'],'url'=>SITE.linkTo($lang,$workRoutes[$i])],array_keys($works))];
}
if($project){
    $entity['mainEntity']=['@type'=>'CreativeWork','name'=>$project['name'],'url'=>$project['url'],'creator'=>['@id'=>$org['@id']],'image'=>[SITE.'/assets/'.$project['image'].'-deskonly.webp',SITE.'/assets/'.$project['image'].'-phoneonly.webp']];
}
if($valid && $route!==''){
    $trail=[['@type'=>'ListItem','position'=>1,'name'=>$t['home'],'item'=>SITE.$home]];
    if($project||$post){
        $trail[]=['@type'=>'ListItem','position'=>2,'name'=>$project?$t['nav'][1]:'Blog',
            'item'=>SITE.$home.($project?'portfolio/':'blog/')];
    }
    $trail[]=['@type'=>'ListItem','position'=>count($trail)+1,'name'=>$project['name']??$title,'item'=>$url];
    $schema[]=['@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumb','itemListElement'=>$trail];
    $entity['breadcrumb']=['@id'=>$url.'#breadcrumb'];
}
$schema[]=$entity;
require ROOT.'/app/layout.php';
