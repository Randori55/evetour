<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
ensure_news_table();
$newsId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$commentError='';
$commentPosted=isset($_GET['comment'])&&$_GET['comment']==='posted';
$charLength=static function(string $value){$count=preg_match_all('/./us',$value,$matches);return $count===false?false:$count;};
if(empty($_SESSION['public_news_csrf'])) $_SESSION['public_news_csrf']=bin2hex(random_bytes(32));
$commentCsrf=$_SESSION['public_news_csrf'];
if($_SERVER['REQUEST_METHOD']==='POST' && $newsId>0){
    $name=trim((string)($_POST['name']??''));
    $body=trim((string)($_POST['body']??''));
    $commentLocale=(string)($_POST['comment_locale']??'');
    if(!hash_equals($commentCsrf,(string)($_POST['csrf']??''))) $commentError='Your session expired. Reload the page and try again.';
    elseif(!in_array($commentLocale,['en','ru'],true)) $commentError='Choose a comment language.';
    elseif(($nameLength=$charLength($name))===false||$nameLength<2||$nameLength>80) $commentError='Name must be between 2 and 80 characters.';
    elseif(($bodyLength=$charLength($body))===false||$bodyLength<2||$bodyLength>3000) $commentError='Comment must be between 2 and 3000 characters.';
    else {
        $exists=$pdo->prepare('SELECT id FROM news WHERE id=?');$exists->execute([$newsId]);
        if(!$exists->fetchColumn()) { http_response_code(404); $newsId=0; }
        else {
            $insert=$pdo->prepare('INSERT INTO news_comments(news_id,author_name,body,locale) VALUES(?,?,?,?)');
            $insert->execute([$newsId,$name,$body,$commentLocale]);
            header('Location: news.php?id='.$newsId.'&lang='.$locale.'&comment=posted#comments',true,303);exit;
        }
    }
}
$items=$pdo->query('SELECT n.id,n.body_en,n.body_ru,n.image,n.created_at,COUNT(c.id) AS comment_count FROM news n LEFT JOIN news_comments c ON c.news_id=n.id GROUP BY n.id,n.body_en,n.body_ru,n.image,n.created_at ORDER BY n.created_at DESC,n.id DESC')->fetchAll();
$detail=null;$comments=[];
if($newsId>0){
    $detailStmt=$pdo->prepare('SELECT id,body_en,body_ru,image,created_at FROM news WHERE id=? LIMIT 1');$detailStmt->execute([$newsId]);$detail=$detailStmt->fetch();
    if(!$detail){http_response_code(404);}
    else {$commentStmt=$pdo->prepare('SELECT author_name,body,locale,created_at FROM news_comments WHERE news_id=? ORDER BY (locale=?) DESC,created_at DESC,id DESC');$commentStmt->execute([$newsId,$locale]);$comments=$commentStmt->fetchAll();}
}
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$isDetail=$newsId>0&&$detail;
$pageTitle=$isDetail?($locale==='ru'?'Новости путешествий':'Travel story').' | '.$siteName:($locale==='ru'?'Новости путешествий по Азербайджану | ':'Azerbaijan Travel News & Stories | ').$siteName;
$pageDescription=$isDetail?trim(strip_tags((string)($locale==='ru'?$detail['body_ru']:$detail['body_en']))):($locale==='ru'?'Новости, места и истории о путешествиях по Баку и Азербайджану от команды ':'Travel news, places and stories from ').$siteName.'.';
$descriptionMatch=[];preg_match('/^.{0,300}/us',$pageDescription,$descriptionMatch);$metaDescription=$descriptionMatch[0]??'';
$newsUrl='https://evetour.az/news.php?lang='.$locale;
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title><meta name="description" content="<?=e($metaDescription)?>">
  <meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
  <link rel="canonical" href="https://evetour.az/news.php<?= $isDetail?'?id='.(int)$newsId.'&amp;lang='.e($locale):'?lang='.e($locale) ?>">
  <link rel="alternate" hreflang="en" href="https://evetour.az/news.php?lang=en"><link rel="alternate" hreflang="ru" href="https://evetour.az/news.php?lang=ru"><link rel="alternate" hreflang="x-default" href="https://evetour.az/news.php?lang=en">
  <meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>"><meta property="og:site_name" content="<?=e($siteName)?>"><meta property="og:type" content="article"><meta property="og:title" content="<?=e($pageTitle)?>"><meta property="og:description" content="<?=e($metaDescription)?>"><meta property="og:url" content="<?=e($newsUrl)?>"><meta property="og:image" content="https://evetour.az/assets/img/logo-mark.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png"><link rel="stylesheet" href="assets/css/news.css?v=20261230">
</head>
<body>
  <header class="journal-nav">
    <a class="journal-brand" href="index.php?lang=<?=e($locale)?>" aria-label="EVE Tour Team home"><span class="brand-mark">E</span><span>EVE <b>TOUR</b> <small>TEAM</small></span></a>
    <nav aria-label="Main navigation"><a href="index.php?lang=<?=e($locale)?>#tours"><?=$locale==='ru'?'Туры':'Tours'?></a><a class="active" href="news.php?lang=<?=e($locale)?>"><?=$locale==='ru'?'Новости':'News'?></a><a href="index.php?lang=<?=e($locale)?>#contact"><?=$locale==='ru'?'Контакты':'Contact'?></a></nav>
    <div class="journal-languages"><a class="<?=$locale==='en'?'active':''?>" href="news.php<?= $isDetail?'?id='.(int)$newsId.'&amp;lang=en':'?lang=en' ?>">EN</a><a class="<?=$locale==='ru'?'active':''?>" href="news.php<?= $isDetail?'?id='.(int)$newsId.'&amp;lang=ru':'?lang=ru' ?>">RU</a></div>
  </header>
  <main>
    <section class="journal-hero">
      <div class="journal-kicker"><span></span><?=$isDetail?($locale==='ru'?'ИСТОРИЯ EVE TOUR':'EVE TOUR STORY'):($locale==='ru'?'ЗАМЕТКИ О ПУТЕШЕСТВИЯХ':'TRAVEL NOTES')?></div>
      <h1><?=$isDetail?($locale==='ru'?'История из Азербайджана':'A story from Azerbaijan'):($locale==='ru'?'Истории из Азербайджана':'Stories from Azerbaijan')?></h1>
      <p><?=$isDetail?($locale==='ru'?'Читайте историю и поделитесь своим мнением.':'Read the story and share your thoughts.'):($locale==='ru'?'Новости, места и впечатления от команды EVE Tour.':'Updates, places and moments shared by the EVE Tour team.')?></p>
      <a class="journal-back" href="index.php?lang=<?=e($locale)?>"><span aria-hidden="true">←</span> <?=$locale==='ru'?'На главную':'Back to EVE Tour'?></a>
    </section>
    <section class="journal-content" aria-label="<?=$locale==='ru'?'Новости':'News'?>">
      <?php if($isDetail):$body=$locale==='ru'?$detail['body_ru']:$detail['body_en'];?>
        <article class="journal-detail">
          <a class="journal-back" href="news.php?lang=<?=e($locale)?>"><span aria-hidden="true">←</span> <?=$locale==='ru'?'Все новости':'All stories'?></a>
          <div class="journal-detail-image"><img src="<?=e(site_image($detail['image']))?>" alt="<?=e($locale==='ru'?'Фото к новости':'News story photo')?>"></div>
          <div class="journal-meta"><span>EVE TOUR · <?=$locale==='ru'?'НОВОСТИ':'JOURNAL'?></span><time datetime="<?=e(date('Y-m-d',strtotime($detail['created_at'])))?>"><?=$locale==='ru'?e(date('d.m.Y',strtotime($detail['created_at']))):e(date('M j, Y',strtotime($detail['created_at'])))?></time></div>
          <div class="journal-detail-copy"><?=nl2br(e($body))?></div>
        </article>
        <section class="comments-section" id="comments" aria-labelledby="comments-title">
          <div class="comments-heading"><div><span class="journal-kicker"><span></span><?=$locale==='ru'?'ОБСУЖДЕНИЕ':'COMMUNITY'?></span><h2 id="comments-title"><?=$locale==='ru'?'Мнения читателей':'Reader comments'?></h2></div><span class="comment-total"><?=count($comments)?> <?=$locale==='ru'?'комм.':'comments'?></span></div>
          <?php if($commentPosted):?><p class="comment-success" role="status"><?=$locale==='ru'?'Спасибо! Ваш комментарий опубликован.':'Thanks! Your comment has been posted.'?></p><?php endif;?>
          <?php if($commentError!==''):?><p class="comment-error" role="alert"><?=e($commentError)?></p><?php endif;?>
          <form class="comment-form" method="post" action="news.php?id=<?=$newsId?>&amp;lang=<?=e($locale)?>#comments">
            <input type="hidden" name="csrf" value="<?=e($commentCsrf)?>">
            <label><?=$locale==='ru'?'Ваше имя':'Your name'?><input name="name" maxlength="80" autocomplete="name" required value="<?=e($_POST['name']??'')?>"></label>
            <label><?=$locale==='ru'?'Язык комментария':'Comment language'?><select name="comment_locale"><option value="en" <?=($_POST['comment_locale']??$locale)==='en'?'selected':''?>>English</option><option value="ru" <?=($_POST['comment_locale']??$locale)==='ru'?'selected':''?>>Русский</option></select></label>
            <label class="comment-message-label"><?=$locale==='ru'?'Ваш комментарий':'Your comment'?><textarea name="body" rows="5" maxlength="3000" required><?=e($_POST['body']??'')?></textarea></label>
            <button type="submit" class="comment-submit"><?=$locale==='ru'?'Отправить комментарий':'Post comment'?> <span aria-hidden="true">→</span></button>
          </form>
          <div class="comment-list">
            <?php foreach($comments as $comment):?><article class="comment-item"><div class="comment-avatar" aria-hidden="true"><?=e(preg_match('/^./us',$comment['author_name'],$initial)?strtoupper($initial[0]):'?')?></div><div class="comment-content"><div class="comment-byline"><strong><?=e($comment['author_name'])?></strong><span class="comment-language"><?=strtoupper(e($comment['locale']))?></span><time datetime="<?=e(date(DATE_ATOM,strtotime($comment['created_at'])))?>"><?=e(date('M j, Y',strtotime($comment['created_at'])))?></time></div><p><?=nl2br(e($comment['body']))?></p></div></article><?php endforeach;?>
            <?php if(!$comments):?><p class="comments-empty"><?=$locale==='ru'?'Пока комментариев нет. Будьте первыми!':'No comments yet. Start the conversation.'?></p><?php endif;?>
          </div>
        </section>
      <?php elseif($newsId>0):?>
        <div class="journal-empty"><h2><?=$locale==='ru'?'Новость не найдена':'Story not found'?></h2><a class="journal-back" href="news.php?lang=<?=e($locale)?>">← <?=$locale==='ru'?'Все новости':'Back to all news'?></a></div>
      <?php elseif(!$items):?>
        <div class="journal-empty"><span class="empty-symbol" aria-hidden="true">✦</span><h2><?=$locale==='ru'?'Скоро здесь появятся новости':'Fresh stories are on the way'?></h2><p><?=$locale==='ru'?'Команда EVE Tour готовит новые истории и обновления.':'The EVE Tour team is preparing new travel stories and updates.'?></p></div>
      <?php else:?>
        <div class="journal-grid">
          <?php foreach($items as $index=>$item):$body=$locale==='ru'?$item['body_ru']:$item['body_en'];if(trim((string)$body)==='')continue;?>
            <?php preg_match('/^.{0,110}/us',trim(strip_tags($body)),$cardExcerpt);?><article class="journal-card"><a class="journal-card-link" href="news.php?id=<?=(int)$item['id']?>&amp;lang=<?=e($locale)?>" aria-label="<?=e($cardExcerpt[0]??'Open story')?>">
              <div class="journal-image-wrap"><img class="journal-image" src="<?=e(site_image($item['image']))?>" alt="<?=e($locale==='ru'?'Фото к новости EVE Tour':'EVE Tour news story photo')?>" loading="<?=$index<2?'eager':'lazy'?>" decoding="async"><span class="journal-index"><?=str_pad((string)($index+1),2,'0',STR_PAD_LEFT)?></span></div>
              <div class="journal-card-body"><div class="journal-meta"><span><?=$locale==='ru'?'EVE TOUR · НОВОСТИ':'EVE TOUR · JOURNAL'?></span><time datetime="<?=e(date('Y-m-d',strtotime($item['created_at'])))?>"><?=$locale==='ru'?e(date('d.m.Y',strtotime($item['created_at']))):e(date('M j, Y',strtotime($item['created_at'])))?></time></div><div class="journal-copy"><?=nl2br(e($body))?></div><span class="journal-comment-count"><span aria-hidden="true">✦</span> <?=(int)$item['comment_count']?> <?=$locale==='ru'?'комм.':'comments'?></span></div>
            </a></article>
          <?php endforeach;?>
        </div>
      <?php endif;?>
    </section>
  </main>
  <footer class="journal-footer"><span>EVE TOUR TEAM</span><span><?=$locale==='ru'?'Частные путешествия по Азербайджану':'Private journeys through Azerbaijan'?></span><a href="index.php?lang=<?=e($locale)?>#contact"><?=$locale==='ru'?'Планируйте поездку':'Plan your trip'?> ↗</a></footer>
</body>
</html>
