<?php
require __DIR__.'/../includes/functions.php';
admin_required();
ensure_news_table();
if(empty($_SESSION['news_csrf'])) $_SESSION['news_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['news_csrf'];
$edit=null;
$error='';
$saved=isset($_GET['saved']);
if(isset($_GET['edit'])){
    $statement=$pdo->prepare('SELECT * FROM news WHERE id=?');
    $statement->execute([(int)$_GET['edit']]);
    $edit=$statement->fetch()?:null;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        if(!hash_equals($csrf,(string)($_POST['csrf']??''))) throw new RuntimeException('Session expired. Reload the page and try again.');
        $id=(int)($_POST['id']??0);
        if(($_POST['action']??'')==='delete'){
            $statement=$pdo->prepare('SELECT image FROM news WHERE id=?');
            $statement->execute([$id]);
            $image=$statement->fetchColumn();
            if($image!==false){
                $pdo->prepare('DELETE FROM news WHERE id=?')->execute([$id]);
                delete_stored_image($image);
            }
            header('Location: news.php?saved=deleted');
            exit;
        }
        $bodyEn=trim((string)($_POST['body_en']??''));
        $bodyRu=trim((string)($_POST['body_ru']??''));
        if($bodyEn===''||$bodyRu==='') throw new RuntimeException('Enter the news text in both English and Russian.');
        if(mb_strlen($bodyEn)>60000||mb_strlen($bodyRu)>60000) throw new RuntimeException('Each news text must be under 60,000 characters.');
        if($id){
            $statement=$pdo->prepare('SELECT image FROM news WHERE id=?');
            $statement->execute([$id]);
            $oldImage=$statement->fetchColumn();
            if($oldImage===false) throw new RuntimeException('News item not found.');
            $image=upload_image('image',(string)$oldImage,'news',$id);
            $statement=$pdo->prepare('UPDATE news SET body_en=?,body_ru=?,image=? WHERE id=?');
            $statement->execute([$bodyEn,$bodyRu,$image,$id]);
        }else{
            $image=upload_image('image',null,'news')??'';
            $statement=$pdo->prepare('INSERT INTO news(body_en,body_ru,image) VALUES(?,?,?)');
            $statement->execute([$bodyEn,$bodyRu,$image]);
        }
        header('Location: news.php?saved=1');
        exit;
    }catch(Throwable $exception){
        $error=$exception->getMessage();
        $edit=['id'=>(int)($_POST['id']??0),'body_en'=>(string)($_POST['body_en']??''),'body_ru'=>(string)($_POST['body_ru']??''),'image'=>''];
        if($edit['id']){
            $statement=$pdo->prepare('SELECT image FROM news WHERE id=?');
            $statement->execute([$edit['id']]);
            $edit['image']=(string)$statement->fetchColumn();
        }
    }
}
$items=$pdo->query('SELECT * FROM news ORDER BY created_at DESC,id DESC')->fetchAll();
$editing=!empty($edit['id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>News | EVE Admin</title>
  <link rel="stylesheet" href="admin.css?v=20261229-2">
  <link rel="stylesheet" href="news.css?v=20261229-2">
</head>
<body class="admin-news-page">
  <header class="top"><div class="wrap"><b>EVE TOUR <span>/</span> News</b><a href="index.php">← Admin overview</a></div></header>
  <main class="news-admin-shell">
    <section class="news-admin-heading"><div><span class="news-admin-kicker">CONTENT STUDIO</span><h1>News</h1><p>Write in English and Russian. Add a photo when you have one; every story also gets its own editorial cover.</p></div><div class="news-total"><strong><?=count($items)?></strong><span>published updates</span></div></section>
    <?php if($error):?><div class="news-alert" role="alert"><?=e($error)?></div><?php elseif($saved):?><div class="news-success" role="status">News update saved.</div><?php endif;?>
    <div class="news-admin-layout">
      <section class="news-editor">
        <div class="news-editor-head"><div><span><?= $editing?'EDIT UPDATE':'NEW UPDATE' ?></span><h2><?= $editing?'Edit news':'Write a news update' ?></h2></div><?php if($editing):?><a href="news.php">Cancel</a><?php endif;?></div>
        <form method="post" enctype="multipart/form-data" class="news-form">
          <input type="hidden" name="csrf" value="<?=e($csrf)?>">
          <input type="hidden" name="id" value="<?=e($edit['id']??0)?>">
          <label for="news-en">English · EN</label>
          <textarea id="news-en" name="body_en" rows="7" maxlength="60000" placeholder="Write the news text in English…" required><?=e($edit['body_en']??'')?></textarea>
          <label for="news-ru">Russian · RU</label>
          <textarea id="news-ru" name="body_ru" rows="7" maxlength="60000" placeholder="Введите текст новости на русском…" required><?=e($edit['body_ru']??'')?></textarea>
          <label for="news-image">Optional story photo</label>
          <?php if(!empty($edit['image'])):?><img class="news-form-preview" id="news-preview" src="<?=e(site_image($edit['image']))?>" alt="Current news image"><div class="news-form-cover is-hidden" id="news-cover-preview" aria-hidden="true"></div><?php else:?><img class="news-form-preview is-hidden" id="news-preview" src="" alt="Selected news image preview"><div class="news-form-cover" id="news-cover-preview" aria-hidden="true"><span>EVE TOUR · AZERBAIJAN</span><strong>FIELD<br>NOTES</strong><i>01</i></div><?php endif;?>
          <input id="news-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="news-image-hint">
          <p id="news-image-hint" class="news-hint">JPG, PNG or WebP. You can publish without a photo, and add or replace one any time.</p>
          <button class="news-save" type="submit"><?=$editing?'Save changes':'Publish news'?> <span aria-hidden="true">↗</span></button>
        </form>
      </section>
      <section class="news-admin-list" aria-labelledby="news-list-title">
        <div class="news-list-heading"><div><span>LIBRARY</span><h2 id="news-list-title">All news</h2></div></div>
        <?php if(!$items):?><div class="news-admin-empty"><span aria-hidden="true">✳</span><strong>No news yet</strong><p>Your first update will appear here and on the public News page.</p></div><?php endif;?>
        <div class="news-admin-items">
          <?php foreach($items as $index=>$item):?>
            <article class="news-admin-item">
              <?php if(trim((string)$item['image'])!==''):?><img src="<?=e(site_image($item['image']))?>" alt="" loading="lazy"><?php else:?><div class="news-admin-cover news-admin-cover--<?=$index%6?>" aria-label="Editorial cover, no photo uploaded"><span>EVE TOUR</span><strong>FIELD NOTES</strong><i><?=str_pad((string)($index+1),2,'0',STR_PAD_LEFT)?></i></div><?php endif;?>
              <div class="news-item-copy"><span class="news-item-date"><?=e(date('M j, Y',strtotime($item['created_at'])))?></span><p><?=e(mb_strimwidth($item['body_en'],0,150,'…'))?></p><small>EN + RU text</small></div>
              <div class="news-item-actions"><a href="?edit=<?=(int)$item['id']?>">Edit</a><form method="post" onsubmit="return confirm('Delete this news item?')"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button type="submit">Delete</button></form></div>
            </article>
          <?php endforeach;?>
        </div>
      </section>
    </div>
  </main>
  <script>
    const fileInput=document.getElementById('news-image');
    const preview=document.getElementById('news-preview');
    const coverPreview=document.getElementById('news-cover-preview');
    fileInput?.addEventListener('change',()=>{const file=fileInput.files?.[0];if(!file||!preview)return;preview.src=URL.createObjectURL(file);preview.classList.remove('is-hidden');coverPreview?.classList.add('is-hidden')});
  </script>
</body>
</html>
