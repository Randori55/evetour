<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
$id=(int)($_GET['id']??0);
$statement=$pdo->prepare('SELECT * FROM tours WHERE id=? LIMIT 1');
$statement->execute([$id]);
$tour=$statement->fetch();
if(!$tour){http_response_code(404);exit('Tour not found.');}
$publicTour=public_tour_content($tour);
if($publicTour['title_en']===''){http_response_code(404);exit('Tour not found.');}
$canIndex=$locale==='ru'?$publicTour['index_ru']:$publicTour['index_en'];
$hasRussian=$publicTour['index_ru'];
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$title=$locale==='ru'&&$hasRussian?$publicTour['title_ru']:$publicTour['title_en'];
$seoTourTitle=$title;
if(preg_match('/^.{49}/u',$title)){
    preg_match('/^.{1,48}/u',$title,$titleMatch);
    $seoTitlePart=$titleMatch[0]??$title;
    $lastSpace=strrpos($seoTitlePart,' ');
    if($lastSpace!==false)$seoTitlePart=substr($seoTitlePart,0,$lastSpace);
    $seoTourTitle=rtrim($seoTitlePart).'…';
}
$description=$locale==='ru'&&$hasRussian?$publicTour['description_ru']:$publicTour['description_en'];
$description=trim((string)$description);
$descriptionText=trim(preg_replace('/\s+/u',' ',strip_tags($description)));
if($descriptionText==='')$descriptionText=$locale==='ru'?'Свяжитесь с EVE Tour Team, чтобы обсудить детали этой экскурсии.':'Contact EVE Tour Team to discuss the details of this tour.';
if(preg_match('/^.{1,170}(?:\s|$)/u',$descriptionText,$descriptionMatch))$metaDescription=trim($descriptionMatch[0]);else $metaDescription=$descriptionText;
$image=site_image($tour['image']??'');
$canonicalUrl='https://evetour.az/tour.php?id='.$id.'&lang='.$locale;
$pageTitle=$seoTourTitle.' | '.$siteName;
$schema=['@context'=>'https://schema.org','@graph'=>[
    ['@type'=>'TouristTrip','@id'=>$canonicalUrl.'#tour','name'=>$title,'description'=>$descriptionText,'url'=>$canonicalUrl,'image'=>'https://evetour.az'.$image,'mainEntityOfPage'=>['@id'=>$canonicalUrl.'#webpage'],'provider'=>['@id'=>'https://evetour.az/#organization']],
    ['@type'=>'WebPage','@id'=>$canonicalUrl.'#webpage','url'=>$canonicalUrl,'name'=>$pageTitle,'description'=>$metaDescription,'inLanguage'=>$locale,'isPartOf'=>['@id'=>'https://evetour.az/#website'],'about'=>['@id'=>$canonicalUrl.'#tour'],'breadcrumb'=>['@id'=>$canonicalUrl.'#breadcrumb']],
    ['@type'=>'BreadcrumbList','@id'=>$canonicalUrl.'#breadcrumb','itemListElement'=>[
        ['@type'=>'ListItem','position'=>1,'name'=>$locale==='ru'?'Главная':'Home','item'=>'https://evetour.az/?lang='.$locale],
        ['@type'=>'ListItem','position'=>2,'name'=>$title,'item'=>$canonicalUrl],
    ]],
]];
$otherStatement=$pdo->prepare('SELECT * FROM tours WHERE id<>? ORDER BY sort_order,id LIMIT 8');
$otherStatement->execute([$id]);
$otherTours=[];
foreach($otherStatement->fetchAll() as $other){$otherPublic=public_tour_content($other);if(empty($otherPublic['title_en']))continue;$other['display_title']=$locale==='ru'&&$otherPublic['index_ru']?$otherPublic['title_ru']:$otherPublic['title_en'];$otherTours[]=$other;}
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title><meta name="description" content="<?=e($metaDescription)?>">
  <meta name="robots" content="<?=$canIndex?'index,follow':'noindex,follow'?>,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
  <link rel="canonical" href="<?=e($canonicalUrl)?>">
  <link rel="alternate" hreflang="en" href="https://evetour.az/tour.php?id=<?=$id?>&amp;lang=en">
  <?php if($hasRussian):?><link rel="alternate" hreflang="ru" href="https://evetour.az/tour.php?id=<?=$id?>&amp;lang=ru"><?php endif;?>
  <link rel="alternate" hreflang="x-default" href="https://evetour.az/tour.php?id=<?=$id?>&amp;lang=en">
  <meta property="og:type" content="article"><meta property="og:site_name" content="<?=e($siteName)?>">
  <meta property="og:title" content="<?=e($pageTitle)?>"><meta property="og:description" content="<?=e($metaDescription)?>">
  <meta property="og:url" content="<?=e($canonicalUrl)?>"><meta property="og:image" content="<?=e('https://evetour.az'.$image)?>">
  <meta property="og:image:alt" content="<?=e($title)?>"><meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>">
  <meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?=e($pageTitle)?>"><meta name="twitter:description" content="<?=e($metaDescription)?>"><meta name="twitter:image" content="<?=e('https://evetour.az'.$image)?>">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css?v=20261231"><link rel="stylesheet" href="assets/css/mobile-nav.css?v=20261226"><link rel="stylesheet" href="assets/css/seo-pages.css?v=20261235">
  <script type="application/ld+json"><?=json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
</head>
<body>
<header><div class="nav">
  <a class="logo" href="index.php?lang=<?=e($locale)?>#about" aria-label="EVE Tour Team"><img class="site-logo" src="assets/img/logo-mark.png" alt=""><span class="brand-lockup"><strong>EVE <em>TOUR</em></strong><small>TEAM</small></span></a>
  <nav id="primary-navigation" aria-label="Primary navigation"><a href="index.php?lang=<?=e($locale)?>#about"><?=e(tr('about'))?></a><a href="index.php?lang=<?=e($locale)?>#tours"><?=e(tr('tours'))?></a><a href="index.php?lang=<?=e($locale)?>#reviews"><?=e(tr('reviews'))?></a><a href="news.php?lang=<?=e($locale)?>"><?=e(tr('news'))?></a><a href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('contact'))?></a></nav>
  <div class="nav-actions"><div class="language-switcher"><a class="<?=$locale==='en'?'active':''?>" href="tour.php?id=<?=$id?>&amp;lang=en">EN</a><a class="<?=$locale==='ru'?'active':''?>" href="tour.php?id=<?=$id?>&amp;lang=ru">RU</a></div><a class="navbtn" href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('book_now'))?></a><button class="nav-toggle" type="button" aria-label="<?=e(tr('open_menu'))?>" aria-controls="primary-navigation" aria-expanded="false"><span aria-hidden="true">☰</span></button></div>
</div></header>
<main class="seo-page">
  <nav class="seo-breadcrumb" aria-label="Breadcrumb"><a href="index.php?lang=<?=e($locale)?>"><?=e($locale==='ru'?'Главная':'Home')?></a><span aria-hidden="true">/</span><span><?=e($title)?></span></nav>
  <article class="tour-detail"><div class="tour-detail-copy"><p class="eyebrow"><?=e($locale==='ru'?'ТУР ПО БАКУ И АЗЕРБАЙДЖАНУ':'BAKU & AZERBAIJAN TOUR')?></p><h1><?=e($title)?></h1><section class="tour-about"><h2><?=e(tr('about'))?></h2><div class="tour-detail-description"><?=nl2br(e($descriptionText))?></div></section><a class="btn" href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('book_now'))?></a></div><img class="tour-detail-image" src="<?=e($image)?>" alt="<?=e($title)?>" fetchpriority="high"></article>
  <?php if($otherTours):?><section class="seo-related"><h2><?=e($locale==='ru'?'Другие туры':'Explore other tours')?></h2><ul><?php foreach($otherTours as $other):?><li><a href="tour.php?id=<?=(int)$other['id']?>&amp;lang=<?=e($locale)?>"><?=e($other['display_title'])?></a></li><?php endforeach;?></ul></section><?php endif;?>
</main>
<footer><div><?=e($siteName)?></div><div><a href="index.php?lang=<?=e($locale)?>#tours"><?=e(tr('tours'))?></a></div><div><?=e(setting('email'))?> · <?=e(setting('phone'))?></div></footer>
<script>document.addEventListener('DOMContentLoaded',()=>{const toggle=document.querySelector('.nav-toggle'),menu=document.getElementById('primary-navigation');if(!toggle||!menu)return;const openLabel=<?=json_encode(tr('open_menu'))?>,closeLabel=<?=json_encode(tr('close_menu'))?>;const close=()=>{menu.classList.remove('is-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label',openLabel)};toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';menu.classList.toggle('is-open',open);toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?closeLabel:openLabel)});menu.querySelectorAll('a').forEach(link=>link.addEventListener('click',close));document.addEventListener('keydown',event=>{if(event.key==='Escape')close()});window.addEventListener('resize',()=>{if(window.innerWidth>900)close()})});</script>
</body></html>
