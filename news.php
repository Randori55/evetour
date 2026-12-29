<?php
require __DIR__.'/includes/functions.php';
$locale=current_locale();
ensure_news_table();
$newsId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
$commentError='';
$commentPosted=isset($_GET['comment'])&&$_GET['comment']==='posted';
$likePosted=isset($_GET['liked'])&&$_GET['liked']==='1';
$charLength=static function(string $value){$count=preg_match_all('/./us',$value,$matches);return $count===false?false:$count;};
$ipHash=news_client_ip_hash();
if(empty($_SESSION['public_news_csrf'])) $_SESSION['public_news_csrf']=bin2hex(random_bytes(32));
$commentCsrf=$_SESSION['public_news_csrf'];
if($_SERVER['REQUEST_METHOD']==='POST' && $newsId>0){
    $action=(string)($_POST['comment_action']??'post');
    if(!hash_equals($commentCsrf,(string)($_POST['csrf']??''))) $commentError='Your session expired. Reload the page and try again.';
    elseif($action==='like'){
        $commentId=filter_var($_POST['comment_id']??null,FILTER_VALIDATE_INT);
        if(!$ipHash)$commentError='Likes are temporarily unavailable.';
        elseif(!$commentId||$commentId<1)$commentError='Comment not found.';
        else{$likeTarget=$pdo->prepare('SELECT id FROM news_comments WHERE id=? AND news_id=?');$likeTarget->execute([$commentId,$newsId]);if(!$likeTarget->fetchColumn())$commentError='Comment not found.';else{$likeInsert=$pdo->prepare('INSERT IGNORE INTO news_comment_likes(comment_id,ip_hash) VALUES(?,?)');$likeInsert->execute([$commentId,$ipHash]);header('Location: news.php?id='.$newsId.'&lang='.$locale.'&liked=1#comment-'.$commentId,true,303);exit;}}
    } elseif($action==='post') {
        $name=trim((string)($_POST['name']??''));$body=trim((string)($_POST['body']??''));
        $parentId=filter_var($_POST['parent_id']??0,FILTER_VALIDATE_INT);$parentId=$parentId===false?0:(int)$parentId;
        if(($nameLength=$charLength($name))===false||$nameLength<2||$nameLength>80)$commentError='Name must be between 2 and 80 characters.';
        elseif(($bodyLength=$charLength($body))===false||$bodyLength<2||$bodyLength>3000)$commentError='Comment must be between 2 and 3000 characters.';
        else {
        $exists=$pdo->prepare('SELECT id FROM news WHERE id=?');$exists->execute([$newsId]);
        if(!$exists->fetchColumn()) { http_response_code(404); $newsId=0; }
        else {
            if($parentId>0){$parentCheck=$pdo->prepare('SELECT id FROM news_comments WHERE id=? AND news_id=?');$parentCheck->execute([$parentId,$newsId]);if(!$parentCheck->fetchColumn())$commentError='Reply target not found.';}
            if($commentError===''){$insert=$pdo->prepare('INSERT INTO news_comments(news_id,parent_id,author_name,body,locale) VALUES(?,?,?,?,?)');$insert->execute([$newsId,$parentId>0?$parentId:null,$name,$body,$locale]);$newCommentId=(int)$pdo->lastInsertId();header('Location: news.php?id='.$newsId.'&lang='.$locale.'&comment=posted#comment-'.$newCommentId,true,303);exit;}
        }
        }
    }else $commentError='Invalid comment action.';
}
$items=$pdo->query('SELECT n.id,n.body_en,n.body_ru,n.image,n.created_at,COUNT(c.id) AS comment_count FROM news n LEFT JOIN news_comments c ON c.news_id=n.id GROUP BY n.id,n.body_en,n.body_ru,n.image,n.created_at ORDER BY n.created_at DESC,n.id DESC')->fetchAll();
$detail=null;$comments=[];$gallery=[];
if($newsId>0){
    $detailStmt=$pdo->prepare('SELECT id,body_en,body_ru,image,created_at,updated_at FROM news WHERE id=? LIMIT 1');$detailStmt->execute([$newsId]);$detail=$detailStmt->fetch();
    if(!$detail){http_response_code(404);}
    else {$commentStmt=$pdo->prepare('SELECT c.id,c.news_id,c.parent_id,c.author_name,c.body,c.locale,c.created_at,COUNT(l.comment_id) AS like_count,MAX(CASE WHEN l.ip_hash=? THEN 1 ELSE 0 END) AS liked_by_me FROM news_comments c LEFT JOIN news_comment_likes l ON l.comment_id=c.id WHERE c.news_id=? GROUP BY c.id,c.news_id,c.parent_id,c.author_name,c.body,c.locale,c.created_at ORDER BY (c.locale=?) DESC,c.created_at DESC,c.id DESC');$commentStmt->execute([$ipHash??'', $newsId,$locale]);$comments=$commentStmt->fetchAll();$galleryStmt=$pdo->prepare('SELECT image FROM news_images WHERE news_id=? ORDER BY sort_order,id');$galleryStmt->execute([$newsId]);$gallery=$galleryStmt->fetchAll(PDO::FETCH_COLUMN);if(!$gallery&&trim((string)$detail['image'])!=='')$gallery=[(string)$detail['image']];}
}
$commentChildren=[];foreach($comments as $comment){$parent=(int)($comment['parent_id']??0);$commentChildren[$parent][]=$comment;}
function render_news_comment(array $comment,array $children,string $locale,int $newsId,string $csrf): void{
    $id=(int)$comment['id'];$liked=(int)$comment['liked_by_me']===1;$likeLabel=$locale==='ru'?'Нравится':'Like';$replyLabel=$locale==='ru'?'Ответить':'Reply';
    echo '<article class="comment-item" id="comment-'.$id.'"><div class="comment-avatar" aria-hidden="true">'.e(preg_match('/^./us',$comment['author_name'],$initial)?strtoupper($initial[0]):'?').'</div><div class="comment-content"><div class="comment-byline"><strong>'.e($comment['author_name']).'</strong><span class="comment-language">'.strtoupper(e($comment['locale'])).'</span><time datetime="'.e(date(DATE_ATOM,strtotime($comment['created_at']))).'">'.e(date('M j, Y',strtotime($comment['created_at']))).'</time></div><p>'.nl2br(e($comment['body'])).'</p><div class="comment-actions"><form method="post" action="news.php?id='.$newsId.'&amp;lang='.e($locale).'#comment-'.$id.'"><input type="hidden" name="csrf" value="'.e($csrf).'"><input type="hidden" name="comment_action" value="like"><input type="hidden" name="comment_id" value="'.$id.'"><button class="comment-like'.($liked?' is-liked':'').'" type="submit" aria-pressed="'.($liked?'true':'false').'"'.($liked?' disabled':'').'><span aria-hidden="true">♥</span> '.$likeLabel.' <span class="like-count">'.(int)$comment['like_count'].'</span></button></form><details class="reply-composer"><summary>'.$replyLabel.'</summary><form class="reply-form" method="post" action="news.php?id='.$newsId.'&amp;lang='.e($locale).'#comments"><input type="hidden" name="csrf" value="'.e($csrf).'"><input type="hidden" name="comment_action" value="post"><input type="hidden" name="parent_id" value="'.$id.'"><label>'.($locale==='ru'?'Ваше имя':'Your name').'<input name="name" maxlength="80" autocomplete="name" required></label><label>'.($locale==='ru'?'Ваш ответ':'Your reply').'<textarea name="body" rows="3" maxlength="3000" required></textarea></label><button type="submit" class="comment-submit">'.($locale==='ru'?'Ответить':'Post reply').' <span aria-hidden="true">→</span></button></form></details></div>';
    if($children){echo '<div class="comment-children">';foreach($children as $child)render_news_comment($child,$GLOBALS['commentChildren'][(int)$child['id']]??[],$locale,$newsId,$csrf);echo '</div>';}
    echo '</div></article>';
}
$siteName=trim((string)setting('site_name','EVE Tour Team'));
if($siteName===''||strcasecmp($siteName,'Your Travel Company')===0)$siteName='EVE Tour Team';
$isDetail=$newsId>0&&$detail;
$detailBody=$isDetail?trim(strip_tags((string)($locale==='ru'?$detail['body_ru']:$detail['body_en']))):'';
$storyTitle='';if($isDetail){$firstLine=trim((string)(preg_split('/[\r\n]+/u',$detailBody,2)[0]??''));preg_match('/^.{0,90}/us',$firstLine,$titleMatch);$storyTitle=trim($titleMatch[0]??'');}
$pageTitle=$isDetail?($storyTitle!==''?$storyTitle:($locale==='ru'?'Новость EVE Tour':'EVE Tour news story')).' | '.$siteName:($locale==='ru'?'Новости путешествий по Азербайджану | ':'Azerbaijan Travel News & Stories | ').$siteName;
$pageDescription=$isDetail?$detailBody:($locale==='ru'?'Новости, места и истории о путешествиях по Баку и Азербайджану от команды ':'Travel news, places and stories from ').$siteName.'.';
$descriptionMatch=[];preg_match('/^.{0,300}/us',$pageDescription,$descriptionMatch);$metaDescription=$descriptionMatch[0]??'';
$newsUrl='https://evetour.az/news.php'.($isDetail?'?id='.(int)$newsId.'&lang='.$locale:'?lang='.$locale);
$detailImage=$isDetail&&trim((string)$detail['image'])!==''?site_image($detail['image']):'';
$newsEnUrl='https://evetour.az/news.php'.($isDetail?'?id='.(int)$newsId.'&lang=en':'?lang=en');
$newsRuUrl='https://evetour.az/news.php'.($isDetail?'?id='.(int)$newsId.'&lang=ru':'?lang=ru');
$ogImage=$detailImage!==''?'https://evetour.az'.$detailImage:'https://evetour.az/assets/img/logo-mark.png';
$pageSchema=$isDetail?[
    '@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>$storyTitle!==''?$storyTitle:($locale==='ru'?'Новость EVE Tour':'EVE Tour news story'),'articleBody'=>$detailBody,
    'datePublished'=>date(DATE_ATOM,strtotime($detail['created_at'])),'dateModified'=>date(DATE_ATOM,strtotime($detail['updated_at']??$detail['created_at'])),'inLanguage'=>$locale,
    'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$newsUrl],'image'=>[$ogImage],'author'=>['@type'=>'Organization','name'=>$siteName],'publisher'=>['@type'=>'Organization','name'=>$siteName],
]:['@context'=>'https://schema.org','@type'=>'CollectionPage','name'=>$pageTitle,'url'=>$newsUrl,'inLanguage'=>$locale];
?>
<!doctype html>
<html lang="<?=e($locale)?>">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=e($pageTitle)?></title><meta name="description" content="<?=e($metaDescription)?>">
  <meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
  <link rel="canonical" href="<?=e($newsUrl)?>">
  <link rel="alternate" hreflang="en" href="<?=e($newsEnUrl)?>"><?php if(!$isDetail||trim((string)$detail['body_ru'])!==''):?><link rel="alternate" hreflang="ru" href="<?=e($newsRuUrl)?>"><?php endif;?><link rel="alternate" hreflang="x-default" href="<?=e($newsEnUrl)?>">
  <meta property="og:locale" content="<?=$locale==='ru'?'ru_RU':'en_US'?>"><meta property="og:site_name" content="<?=e($siteName)?>"><meta property="og:type" content="<?=$isDetail?'article':'website'?>"><meta property="og:title" content="<?=e($pageTitle)?>"><meta property="og:description" content="<?=e($metaDescription)?>"><meta property="og:url" content="<?=e($newsUrl)?>"><meta property="og:image" content="<?=e($ogImage)?>">
  <link rel="icon" type="image/png" sizes="512x512" href="/assets/img/favicon.png"><link rel="stylesheet" href="assets/css/news.css?v=20261231-4">
  <script type="application/ld+json"><?=json_encode($pageSchema,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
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
          <?php if($gallery):?><section class="news-carousel<?=count($gallery)===1?' news-carousel--single':''?>" data-news-carousel aria-label="<?=$locale==='ru'?'Фотографии новости':'News photo carousel'?>">
            <div class="news-carousel-stage" data-carousel-stage tabindex="0" aria-live="off">
              <?php foreach($gallery as $photoIndex=>$photo):?><figure class="news-carousel-slide" data-carousel-slide <?=$photoIndex===0?'':'hidden'?> aria-label="<?=$locale==='ru'?'Фото ':'Photo '?><?=($photoIndex+1)?> / <?=count($gallery)?>"><img src="<?=e(site_image($photo))?>" alt="<?=e(($locale==='ru'?'Фото к новости ':'News photo ').($photoIndex+1))?>" loading="<?=$photoIndex===0?'eager':'lazy'?>" decoding="async"><figcaption><span>EVE TOUR / PHOTO JOURNAL</span><strong><?=str_pad((string)($photoIndex+1),2,'0',STR_PAD_LEFT)?></strong><i><?=str_pad((string)count($gallery),2,'0',STR_PAD_LEFT)?></i></figcaption></figure><?php endforeach;?>
              <?php if(count($gallery)>1):?><button class="news-carousel-arrow news-carousel-prev" type="button" data-carousel-prev aria-label="<?=$locale==='ru'?'Предыдущее фото':'Previous photo'?>"><span aria-hidden="true">←</span></button><button class="news-carousel-arrow news-carousel-next" type="button" data-carousel-next aria-label="<?=$locale==='ru'?'Следующее фото':'Next photo'?>"><span aria-hidden="true">→</span></button><?php endif;?>
              <span class="news-carousel-stamp">AZ / EVE TOUR</span>
            </div>
            <?php if(count($gallery)>1):?><div class="news-carousel-rail"><div class="news-carousel-progress" aria-hidden="true"><span data-carousel-progress></span></div><div class="news-carousel-rail-meta"><span data-carousel-counter>01 / <?=str_pad((string)count($gallery),2,'0',STR_PAD_LEFT)?></span><button class="news-carousel-toggle" type="button" data-carousel-toggle aria-pressed="false"><?=$locale==='ru'?'Пауза':'Pause'?></button></div><div class="news-carousel-thumbs" role="group" aria-label="<?=$locale==='ru'?'Выбрать фото':'Choose a photo'?>"><?php foreach($gallery as $photoIndex=>$photo):?><button type="button" class="news-carousel-thumb<?=$photoIndex===0?' is-active':''?>" data-carousel-to="<?=$photoIndex?>" aria-label="<?=$locale==='ru'?'Показать фото ':'Show photo '?><?=($photoIndex+1)?>" aria-pressed="<?=$photoIndex===0?'true':'false'?>"><img src="<?=e(site_image($photo))?>" alt="" loading="lazy"></button><?php endforeach;?></div></div><?php endif;?>
          </section><?php else:?><div class="journal-detail-cover journal-cover--<?=((int)$detail['id']-1)%6?>" aria-label="EVE Tour editorial cover"><span>EVE TOUR · AZERBAIJAN</span><strong>FIELD<br>NOTES</strong><i>№ <?=str_pad((string)$detail['id'],2,'0',STR_PAD_LEFT)?></i></div><?php endif;?>
          <div class="journal-meta"><span>EVE TOUR · <?=$locale==='ru'?'НОВОСТИ':'JOURNAL'?></span><time datetime="<?=e(date('Y-m-d',strtotime($detail['created_at'])))?>"><?=$locale==='ru'?e(date('d.m.Y',strtotime($detail['created_at']))):e(date('M j, Y',strtotime($detail['created_at'])))?></time></div>
          <div class="journal-detail-copy"><?=nl2br(e($body))?></div>
        </article>
        <section class="comments-section" id="comments" aria-labelledby="comments-title">
          <div class="comments-heading"><div><span class="journal-kicker"><span></span><?=$locale==='ru'?'ОБСУЖДЕНИЕ':'COMMUNITY'?></span><h2 id="comments-title"><?=$locale==='ru'?'Мнения читателей':'Reader comments'?></h2></div><span class="comment-total"><?=count($comments)?> <?=$locale==='ru'?'комм.':'comments'?></span></div>
          <?php if($commentPosted):?><p class="comment-success" role="status"><?=$locale==='ru'?'Спасибо! Ваш комментарий опубликован.':'Thanks! Your comment has been posted.'?></p><?php endif;?>
          <?php if($likePosted):?><p class="comment-success" role="status"><?=$locale==='ru'?'Спасибо за вашу отметку.':'Thanks for your like.'?></p><?php endif;?>
          <?php if($commentError!==''):?><p class="comment-error" role="alert"><?=e($commentError)?></p><?php endif;?>
          <form class="comment-form" method="post" action="news.php?id=<?=$newsId?>&amp;lang=<?=e($locale)?>#comments">
            <input type="hidden" name="csrf" value="<?=e($commentCsrf)?>">
            <input type="hidden" name="comment_action" value="post"><input type="hidden" name="parent_id" value="0">
            <label><?=$locale==='ru'?'Ваше имя':'Your name'?><input name="name" maxlength="80" autocomplete="name" required value="<?=e($_POST['name']??'')?>"></label>
            <label class="comment-message-label"><?=$locale==='ru'?'Ваш комментарий':'Your comment'?><textarea name="body" rows="5" maxlength="3000" required><?=e($_POST['body']??'')?></textarea></label>
            <button type="submit" class="comment-submit"><?=$locale==='ru'?'Отправить комментарий':'Post comment'?> <span aria-hidden="true">→</span></button>
          </form>
          <div class="comment-list">
            <?php foreach($commentChildren[0]??[] as $comment)render_news_comment($comment,$commentChildren[(int)$comment['id']]??[],$locale,$newsId,$commentCsrf);?>
            <?php if(!$comments):?><p class="comments-empty"><?=$locale==='ru'?'Пока комментариев нет. Будьте первыми!':'No comments yet. Start the conversation.'?></p><?php endif;?>
          </div>
        </section>
      <?php elseif($newsId>0):?>
        <div class="journal-empty"><h2><?=$locale==='ru'?'Новость не найдена':'Story not found'?></h2><a class="journal-back" href="news.php?lang=<?=e($locale)?>">← <?=$locale==='ru'?'Все новости':'Back to all news'?></a></div>
      <?php elseif(!$items):?>
        <div class="journal-empty"><span class="empty-symbol" aria-hidden="true">✦</span><h2><?=$locale==='ru'?'Скоро здесь появятся новости':'Fresh stories are on the way'?></h2><p><?=$locale==='ru'?'Команда EVE Tour готовит новые истории и обновления.':'The EVE Tour team is preparing new travel stories and updates.'?></p></div>
      <?php else:?>
        <div class="journal-grid">
          <?php foreach($items as $index=>$item):$body=$locale==='ru'?$item['body_ru']:$item['body_en'];$cardImage=trim((string)$item['image'])!==''?site_image($item['image']):'';if(trim((string)$body)==='')continue;?>
            <?php preg_match('/^.{0,110}/us',trim(strip_tags($body)),$cardExcerpt);?><article class="journal-card"><a class="journal-card-link" href="news.php?id=<?=(int)$item['id']?>&amp;lang=<?=e($locale)?>" aria-label="<?=e($cardExcerpt[0]??'Open story')?>">
              <div class="journal-image-wrap"><?php if($cardImage!==''):?><img class="journal-image" src="<?=e($cardImage)?>" alt="<?=e($locale==='ru'?'Фото к новости EVE Tour':'EVE Tour news story photo')?>" loading="<?=$index<2?'eager':'lazy'?>" decoding="async"><?php else:?><div class="journal-cover journal-cover--<?=$index%6?>" aria-hidden="true"><span>EVE TOUR · AZERBAIJAN</span><strong>FIELD<br>NOTES</strong><i><?=str_pad((string)($index+1),2,'0',STR_PAD_LEFT)?></i></div><?php endif;?><span class="journal-index"><?=str_pad((string)($index+1),2,'0',STR_PAD_LEFT)?></span></div>
              <div class="journal-card-body"><div class="journal-meta"><span><?=$locale==='ru'?'EVE TOUR · НОВОСТИ':'EVE TOUR · JOURNAL'?></span><time datetime="<?=e(date('Y-m-d',strtotime($item['created_at'])))?>"><?=$locale==='ru'?e(date('d.m.Y',strtotime($item['created_at']))):e(date('M j, Y',strtotime($item['created_at'])))?></time></div><div class="journal-copy"><?=nl2br(e($body))?></div><span class="journal-comment-count"><span aria-hidden="true">✦</span> <?=(int)$item['comment_count']?> <?=$locale==='ru'?'комм.':'comments'?></span></div>
            </a></article>
          <?php endforeach;?>
        </div>
      <?php endif;?>
    </section>
  </main>
  <footer class="journal-footer"><span>EVE TOUR TEAM</span><span><?=$locale==='ru'?'Частные путешествия по Азербайджану':'Private journeys through Azerbaijan'?></span><a href="index.php?lang=<?=e($locale)?>#contact"><?=$locale==='ru'?'Планируйте поездку':'Plan your trip'?> ↗</a></footer>
  <script>
    document.querySelectorAll('[data-news-carousel]').forEach(carousel=>{
      const stage=carousel.querySelector('[data-carousel-stage]');
      const slides=Array.from(carousel.querySelectorAll('[data-carousel-slide]'));
      const thumbs=Array.from(carousel.querySelectorAll('[data-carousel-to]'));
      const counter=carousel.querySelector('[data-carousel-counter]');
      const progress=carousel.querySelector('[data-carousel-progress]');
      const toggle=carousel.querySelector('[data-carousel-toggle]');
      const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
      const carouselLabels=document.documentElement.lang==='ru'?{play:'Продолжить',pause:'Пауза'}:{play:'Play',pause:'Pause'};
      if(slides.length<2)return;
      let active=0,timer=null,paused=reduced.matches,pointerInside=false,focusInside=false;
      if(toggle&&paused){toggle.textContent=carouselLabels.play;toggle.setAttribute('aria-pressed','true')}
      const canRun=()=>!paused&&!pointerInside&&!focusInside&&!document.hidden&&!reduced.matches;
      function update(index,announce=false){
        active=(index+slides.length)%slides.length;
        slides.forEach((slide,i)=>{slide.hidden=i!==active});
        thumbs.forEach((button,i)=>{const selected=i===active;button.classList.toggle('is-active',selected);button.setAttribute('aria-pressed',selected?'true':'false')});
        if(counter)counter.textContent=`${String(active+1).padStart(2,'0')} / ${String(slides.length).padStart(2,'0')}`;
        if(progress)progress.style.setProperty('--slide-progress',`${((active+1)/slides.length)*100}%`);
        if(stage)stage.setAttribute('aria-live',announce?'polite':'off');
        if(announce)thumbs[active]?.scrollIntoView({behavior:reduced.matches?'auto':'smooth',block:'nearest',inline:'nearest'});
      }
      function schedule(){clearTimeout(timer);if(canRun())timer=setTimeout(()=>{update(active+1);schedule()},6200)}
      carousel.querySelector('[data-carousel-prev]')?.addEventListener('click',()=>{update(active-1,true);schedule()});
      carousel.querySelector('[data-carousel-next]')?.addEventListener('click',()=>{update(active+1,true);schedule()});
      thumbs.forEach((button,index)=>button.addEventListener('click',()=>{update(index,true);schedule()}));
      toggle?.addEventListener('click',()=>{paused=!paused;toggle.setAttribute('aria-pressed',paused?'true':'false');toggle.textContent=paused?carouselLabels.play:carouselLabels.pause;schedule()});
      stage?.addEventListener('keydown',event=>{if(event.key==='ArrowLeft'){event.preventDefault();update(active-1,true);schedule()}else if(event.key==='ArrowRight'){event.preventDefault();update(active+1,true);schedule()}});
      let touchX=null;stage?.addEventListener('pointerdown',event=>{if(event.pointerType==='touch')touchX=event.clientX});stage?.addEventListener('pointerup',event=>{if(touchX===null)return;const delta=event.clientX-touchX;touchX=null;if(Math.abs(delta)>42){update(active+(delta<0?1:-1),true);schedule()}});
      carousel.addEventListener('pointerenter',()=>{pointerInside=true;schedule()});carousel.addEventListener('pointerleave',()=>{pointerInside=false;schedule()});
      carousel.addEventListener('focusin',()=>{focusInside=true;schedule()});carousel.addEventListener('focusout',event=>{if(!carousel.contains(event.relatedTarget)){focusInside=false;schedule()}});
      document.addEventListener('visibilitychange',schedule);reduced.addEventListener?.('change',()=>{paused=reduced.matches;schedule()});
      update(0);schedule();
    });
  </script>
</body>
</html>
