<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
ensure_news_table();
$items=$pdo->query('SELECT id,body_en,body_ru,image,created_at FROM news ORDER BY created_at DESC,id DESC')->fetchAll();
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$newsUrl='https://evetour.az/news.php?lang='.$locale;
$pageTitle=$locale==='ru'?'Новости путешествий по Азербайджану | '.$siteName:'Azerbaijan Travel News & Stories | '.$siteName;
$pageDescription=$locale==='ru'
    ? 'Новости, места и истории о путешествиях по Баку и Азербайджану от команды '.$siteName.'.'
    : 'Travel news, places and stories from '.$siteName.', featuring experiences across Baku and Azerbaijan.';
$newsSchema=[
    '@context'=>'https://schema.org',
    '@graph'=>[
        [
            '@type'=>'CollectionPage',
            '@id'=>$newsUrl.'#webpage',
            'url'=>$newsUrl,
            'name'=>$pageTitle,
            'description'=>$pageDescription,
            'inLanguage'=>$locale,
            'isPartOf'=>['@type'=>'WebSite','@id'=>'https://evetour.az/#website','name'=>$siteName,'url'=>'https://evetour.az/'],
            'about'=>['@type'=>'Thing','name'=>$locale==='ru'?'Путешествия по Азербайджану':'Travel in Azerbaijan'],
        ],
        [
            '@type'=>'BreadcrumbList',
            'itemListElement'=>[
                ['@type'=>'ListItem','position'=>1,'name'=>$locale==='ru'?'Главная':'Home','item'=>'https://evetour.az/?lang='.$locale],
                ['@type'=>'ListItem','position'=>2,'name'=>$locale==='ru'?'Новости':'News','item'=>$newsUrl],
            ],
        ],
    ],
];
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title>
  <meta name="description" content="<?=e($pageDescription)?>">
  <meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
  <link rel="canonical" href="https://evetour.az/news.php?lang=<?=e($locale)?>">
  <link rel="alternate" hreflang="en" href="https://evetour.az/news.php?lang=en">
  <link rel="alternate" hreflang="ru" href="https://evetour.az/news.php?lang=ru">
  <link rel="alternate" hreflang="x-default" href="https://evetour.az/news.php?lang=en">
  <meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>">
  <meta property="og:site_name" content="<?=e($siteName)?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?=e($pageTitle)?>">
  <meta property="og:description" content="<?=e($pageDescription)?>">
  <meta property="og:url" content="https://evetour.az/news.php?lang=<?=e($locale)?>">
  <meta property="og:image" content="https://evetour.az/assets/img/logo-mark.png">
  <meta property="og:image:alt" content="<?=e($siteName)?> logo">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?=e($pageTitle)?>">
  <meta name="twitter:description" content="<?=e($pageDescription)?>">
  <meta name="twitter:image" content="https://evetour.az/assets/img/logo-mark.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png">
  <link rel="stylesheet" href="assets/css/news.css?v=20261226">
  <script type="application/ld+json"><?=json_encode($newsSchema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
</head>
<body>
  <header class="journal-nav">
    <a class="journal-brand" href="index.php?lang=<?=e($locale)?>" aria-label="EVE Tour Team home"><span class="brand-mark">E</span><span>EVE <b>TOUR</b> <small>TEAM</small></span></a>
    <nav aria-label="Main navigation">
      <a href="index.php?lang=<?=e($locale)?>#tours"><?=$locale==='ru'?'Туры':'Tours'?></a>
      <a class="active" href="news.php?lang=<?=e($locale)?>"><?=$locale==='ru'?'Новости':'News'?></a>
      <a href="index.php?lang=<?=e($locale)?>#contact"><?=$locale==='ru'?'Контакты':'Contact'?></a>
    </nav>
    <div class="journal-languages"><a class="<?=$locale==='en'?'active':''?>" href="news.php?lang=en">EN</a><a class="<?=$locale==='ru'?'active':''?>" href="news.php?lang=ru">RU</a></div>
  </header>
  <main>
    <section class="journal-hero">
      <div class="journal-kicker"><span></span><?=$locale==='ru'?'ЗАМЕТКИ О ПУТЕШЕСТВИЯХ':'TRAVEL NOTES'?></div>
      <h1><?=$locale==='ru'?'Истории из Азербайджана':'Stories from Azerbaijan'?></h1>
      <p><?=$locale==='ru'?'Новости, места и впечатления от команды EVE Tour.':'Updates, places and moments shared by the EVE Tour team.'?></p>
      <a class="journal-back" href="index.php?lang=<?=e($locale)?>"><span aria-hidden="true">←</span> <?=$locale==='ru'?'На главную':'Back to EVE Tour'?></a>
    </section>
    <section class="journal-content" aria-label="<?=$locale==='ru'?'Новости':'News'?>">
      <?php if(!$items):?>
        <div class="journal-empty"><span class="empty-symbol" aria-hidden="true">✳</span><h2><?=$locale==='ru'?'Скоро здесь появятся новости':'Fresh stories are on the way'?></h2><p><?=$locale==='ru'?'Команда EVE Tour готовит новые истории и обновления.':'The EVE Tour team is preparing new travel stories and updates.'?></p></div>
      <?php else:?>
        <div class="journal-grid">
          <?php foreach($items as $index=>$item):$body=$locale==='ru'?$item['body_ru']:$item['body_en'];if(trim((string)$body)==='')continue;?>
            <article class="journal-card">
              <div class="journal-image-wrap"><img class="journal-image" src="<?=e(site_image($item['image']))?>" alt="<?=e($locale==='ru'?'Фотография к новости EVE Tour':'EVE Tour news story photo')?>" loading="<?=$index<2?'eager':'lazy'?>" decoding="async"><span class="journal-index"><?=str_pad((string)($index+1),2,'0',STR_PAD_LEFT)?></span></div>
              <div class="journal-card-body"><div class="journal-meta"><span><?=$locale==='ru'?'EVE TOUR · НОВОСТИ':'EVE TOUR · JOURNAL'?></span><time datetime="<?=e(date('Y-m-d',strtotime($item['created_at'])))?>"><?=$locale==='ru'?e(date('d.m.Y',strtotime($item['created_at']))):e(date('M j, Y',strtotime($item['created_at'])))?></time></div><div class="journal-copy"><?=nl2br(e($body))?></div></div>
            </article>
          <?php endforeach;?>
        </div>
      <?php endif;?>
    </section>
  </main>
  <footer class="journal-footer"><span>EVE TOUR TEAM</span><span><?=$locale==='ru'?'Частные путешествия по Азербайджану':'Private journeys through Azerbaijan'?></span><a href="index.php?lang=<?=e($locale)?>#contact"><?=$locale==='ru'?'Планируйте поездку':'Plan your trip'?> ↗</a></footer>
</body>
</html>
