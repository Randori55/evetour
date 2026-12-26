<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$tours=$pdo->query('SELECT id,title,title_en,title_ru,description,description_en,description_ru,price,image FROM tours ORDER BY sort_order,id')->fetchAll();
foreach($tours as &$tour){
    $tour['display_title']=$locale==='ru'?($tour['title_ru']?:$tour['title_en']?:$tour['title']):($tour['title_en']?:$tour['title']);
    $tour['display_description']=$locale==='ru'?($tour['description_ru']?:$tour['description_en']?:$tour['description']):($tour['description_en']?:$tour['description']);
    $tour['image']=site_image($tour['image']??'');
}
unset($tour);
$canonicalUrl='https://evetour.az/tours.php?lang='.$locale;
$pageTitle=$locale==='ru'?'Индивидуальные экскурсии по Баку и Азербайджану | '.$siteName:'Private Tours in Baku & Azerbaijan | '.$siteName;
$pageDescription=$locale==='ru'
    ? 'Выберите индивидуальную экскурсию по Баку и Азербайджану от '.$siteName.'. Посмотрите описания и цены туров, затем свяжитесь с командой для планирования поездки.'
    : 'Explore private tours in Baku and Azerbaijan with '.$siteName.'. Compare tour descriptions and prices, then contact our team to plan your trip.';
$items=[];
foreach($tours as $index=>$tour){
    $items[]=['@type'=>'ListItem','position'=>$index+1,'name'=>$tour['display_title'],'url'=>'https://evetour.az/tour.php?id='.(int)$tour['id'].'&lang='.$locale];
}
$schema=['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$pageTitle,'description'=>$pageDescription,'url'=>$canonicalUrl,'inLanguage'=>$locale,'mainEntity'=>['@type'=>'ItemList','itemListElement'=>$items]];
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title>
  <meta name="description" content="<?=e($pageDescription)?>">
  <link rel="canonical" href="<?=e($canonicalUrl)?>">
  <link rel="alternate" hreflang="en" href="https://evetour.az/tours.php?lang=en">
  <link rel="alternate" hreflang="ru" href="https://evetour.az/tours.php?lang=ru">
  <link rel="alternate" hreflang="x-default" href="https://evetour.az/tours.php?lang=en">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?=e($siteName)?>">
  <meta property="og:title" content="<?=e($pageTitle)?>">
  <meta property="og:description" content="<?=e($pageDescription)?>">
  <meta property="og:url" content="<?=e($canonicalUrl)?>">
  <meta property="og:image" content="https://evetour.az/assets/img/logo-mark.png">
  <meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?=e($pageTitle)?>">
  <meta name="twitter:description" content="<?=e($pageDescription)?>">
  <meta name="twitter:image" content="https://evetour.az/assets/img/logo-mark.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css?v=20261227">
  <link rel="stylesheet" href="assets/css/hero-full-width.css?v=20261008">
  <link rel="stylesheet" href="assets/css/mobile-nav.css?v=20261226">
  <link rel="stylesheet" href="assets/css/seo-pages.css?v=20261226">
  <script type="application/ld+json"><?=json_encode($schema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
</head>
<body>
<header><div class="nav">
  <a class="logo" href="index.php?lang=<?=e($locale)?>#about" aria-label="EVE Tour Team"><img class="site-logo" src="assets/img/logo-mark.png" alt=""><span class="brand-lockup"><strong>EVE <em>TOUR</em></strong><small>TEAM</small></span></a>
  <nav id="primary-navigation" aria-label="Primary navigation">
    <a href="index.php?lang=<?=e($locale)?>#about"><?=e(tr('about'))?></a>
    <a href="tours.php?lang=<?=e($locale)?>" aria-current="page"><?=e(tr('tours'))?></a>
    <a href="index.php?lang=<?=e($locale)?>#reviews"><?=e(tr('reviews'))?></a>
    <a href="news.php?lang=<?=e($locale)?>"><?=e(tr('news'))?></a>
    <a href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('contact'))?></a>
  </nav>
  <div class="nav-actions"><div class="language-switcher"><a class="<?=$locale==='en'?'active':''?>" href="tours.php?lang=en">EN</a><a class="<?=$locale==='ru'?'active':''?>" href="tours.php?lang=ru">RU</a></div><a class="navbtn" href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('book_now'))?></a><button class="nav-toggle" type="button" aria-label="<?=e(tr('open_menu'))?>" aria-controls="primary-navigation" aria-expanded="false"><span aria-hidden="true">☰</span></button></div>
</div></header>
<main class="seo-page">
  <nav class="seo-breadcrumb" aria-label="Breadcrumb"><a href="index.php?lang=<?=e($locale)?>"><?=e($locale==='ru'?'Главная':'Home')?></a><span aria-hidden="true">/</span><span><?=e($locale==='ru'?'Туры':'Tours')?></span></nav>
  <header class="seo-page-heading"><p class="eyebrow"><?=e($locale==='ru'?'ПУТЕШЕСТВИЯ ПО АЗЕРБАЙДЖАНУ':'TRAVEL IN AZERBAIJAN')?></p><h1><?=e($locale==='ru'?'Индивидуальные экскурсии по Баку и Азербайджану':'Private Tours in Baku and Azerbaijan')?></h1><p><?=e($locale==='ru'?'Выберите тур, посмотрите его описание и цену. Если хотите обсудить детали поездки, свяжитесь с командой EVE Tour Team.':'Choose a tour and review its description and price. Contact EVE Tour Team to discuss the details of your trip.')?></p></header>
  <section class="seo-tour-section" aria-labelledby="available-tours-title"><div class="section-title"><span><?=e(tr('tour_label'))?></span><h2 id="available-tours-title"><?=e($locale==='ru'?'Доступные туры':'Available tours')?></h2></div>
  <?php if(!$tours):?><p><?=e($locale==='ru'?'Информация о турах скоро появится.':'Tour information will be available soon.')?></p><?php else:?><div class="tour-grid seo-tour-grid">
    <?php foreach($tours as $tour):?><article class="tour"><a class="seo-tour-image" href="tour.php?id=<?=(int)$tour['id']?>&amp;lang=<?=e($locale)?>"><img src="<?=e($tour['image'])?>" alt="<?=e($tour['display_title'])?>" loading="lazy" decoding="async"></a><div class="tour-body"><h3><a href="tour.php?id=<?=(int)$tour['id']?>&amp;lang=<?=e($locale)?>"><?=e($tour['display_title'])?></a></h3><p><?=e($tour['display_description'])?></p><?php if(trim((string)$tour['price'])!==''):?><b><?=e($tour['price'])?></b><?php endif;?><a class="seo-tour-link" href="tour.php?id=<?=(int)$tour['id']?>&amp;lang=<?=e($locale)?>"><?=e(tr('view_tour'))?> →</a></div></article><?php endforeach;?>
  </div><?php endif;?></section>
  <section class="seo-contact"><h2><?=e(tr('plan_trip'))?></h2><p><?=e(tr('contact_intro'))?></p><a class="btn" href="index.php?lang=<?=e($locale)?>#contact"><?=e(tr('book_now'))?></a></section>
</main>
<footer><div><?=e($siteName)?></div><div><a href="index.php?lang=<?=e($locale)?>#about"><?=e($locale==='ru'?'Главная':'Home')?></a></div><div><?=e(setting('email'))?> · <?=e(setting('phone'))?></div></footer>
<script>document.addEventListener('DOMContentLoaded',()=>{const toggle=document.querySelector('.nav-toggle'),menu=document.getElementById('primary-navigation');if(!toggle||!menu)return;const openLabel=<?=json_encode(tr('open_menu'))?>,closeLabel=<?=json_encode(tr('close_menu'))?>;const close=()=>{menu.classList.remove('is-open');toggle.setAttribute('aria-expanded','false');toggle.setAttribute('aria-label',openLabel)};toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';menu.classList.toggle('is-open',open);toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?closeLabel:openLabel)});menu.querySelectorAll('a').forEach(link=>link.addEventListener('click',close));document.addEventListener('keydown',event=>{if(event.key==='Escape')close()});window.addEventListener('resize',()=>{if(window.innerWidth>900)close()})});</script>
</body></html>
