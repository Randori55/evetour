<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
$tours=$pdo->query('SELECT * FROM tours ORDER BY sort_order,id')->fetchAll();
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$pageTitle=$locale==='ru'?'Туры по Баку и Азербайджану | '.$siteName:'Tours in Baku and Azerbaijan | '.$siteName;
$pageDescription=$locale==='ru'
    ? 'Выберите экскурсию по Баку и Азербайджану. Подробное описание маршрута и фотографии каждого тура.'
    : 'Choose a tour in Baku and Azerbaijan. Read each tour description and view photos before opening its details.';
$tourItems=[];
foreach($tours as $tour){
    $content=public_tour_content($tour);
    $title=$locale==='ru'&&$content['title_ru']!==''?$content['title_ru']:$content['title_en'];
    $description=$locale==='ru'&&$content['description_ru']!==''?$content['description_ru']:$content['description_en'];
    $tourItems[]=['id'=>(int)$tour['id'],'title'=>$title,'description'=>$description,'image'=>site_image($tour['image']??'')];
}
$canonical='https://evetour.az/tours.php?lang='.$locale;
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title>
  <meta name="description" content="<?=e($pageDescription)?>">
  <link rel="canonical" href="<?=e($canonical)?>">
  <link rel="alternate" hreflang="en" href="https://evetour.az/tours.php?lang=en">
  <link rel="alternate" hreflang="ru" href="https://evetour.az/tours.php?lang=ru">
  <link rel="alternate" hreflang="x-default" href="https://evetour.az/tours.php?lang=en">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png">
  <link rel="stylesheet" href="assets/css/style.css?v=20261231">
  <link rel="stylesheet" href="assets/css/hero-full-width.css?v=20261231">
  <link rel="stylesheet" href="assets/css/mobile-nav.css?v=20261226">
  <link rel="stylesheet" href="assets/css/seo-pages.css?v=20261231">
  <script type="application/ld+json"><?=json_encode(['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$pageTitle,'description'=>$pageDescription,'url'=>$canonical,'inLanguage'=>$locale,'mainEntity'=>array_map(static fn($t)=>['@type'=>'TouristTrip','name'=>$t['title'],'description'=>trim(strip_tags($t['description'])),'url'=>'https://evetour.az/tour.php?id='.$t['id'].'&lang='.$locale],$tourItems)],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
</head>
<body>
<header><div class="nav">
  <a class="logo" href="/?lang=<?=e($locale)?>#about" aria-label="EVE Tour Team"><img class="site-logo" src="assets/img/logo-mark.png" alt=""><span class="brand-lockup"><strong>EVE <em>TOUR</em></strong><small>TEAM</small></span></a>
  <nav aria-label="Main navigation"><a href="/?lang=<?=e($locale)?>#about"><?=e($locale==='ru'?'Главная':'Home')?></a><a href="/?lang=<?=e($locale)?>#contact"><?=e(tr('contact'))?></a></nav>
  <div class="nav-actions"><div class="language-switcher"><a class="<?=$locale==='en'?'active':''?>" href="?lang=en">EN</a><a class="<?=$locale==='ru'?'active':''?>" href="?lang=ru">RU</a></div></div>
</div></header>
<main class="seo-page tours-index">
  <nav class="seo-breadcrumb" aria-label="Breadcrumb"><a href="/?lang=<?=e($locale)?>#about"><?=e($locale==='ru'?'Главная':'Home')?></a><span aria-hidden="true">/</span><span><?=e(tr('tours'))?></span></nav>
  <header class="tours-index-heading"><p class="eyebrow"><?=e(tr('tour_label'))?></p><h1><?=e(tr('tours'))?></h1><p><?=e($pageDescription)?></p></header>
  <div class="tours-index-list">
    <?php foreach($tourItems as $item): $detailUrl='/tour.php?id='.$item['id'].'&lang='.$locale; ?>
    <article class="tours-index-item">
      <a class="tours-index-image" href="<?=e($detailUrl)?>"><img src="<?=e($item['image'])?>" alt="<?=e($item['title'])?>" loading="lazy" decoding="async"></a>
      <div><h2><a href="<?=e($detailUrl)?>"><?=e($item['title'])?></a></h2><p><?=nl2br(e($item['description']))?></p></div>
    </article>
    <?php endforeach;?>
  </div>
</main>
<footer><div><?=e($siteName)?></div><div><a href="/?lang=<?=e($locale)?>#tours"><?=e(tr('tours'))?></a></div><div><?=e(setting('email'))?> · <?=e(setting('phone'))?></div></footer>
</body>
</html>
