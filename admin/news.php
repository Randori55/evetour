<?php
require __DIR__.'/../includes/functions.php';
admin_required();
ensure_news_table();
if(empty($_SESSION['news_csrf'])) $_SESSION['news_csrf']=bin2hex(random_bytes(32));
$csrf=$_SESSION['news_csrf'];
$edit=null;
$error='';
$saved=isset($_GET['saved']);
$existingImages=[];
if(isset($_GET['edit'])){
    $statement=$pdo->prepare('SELECT * FROM news WHERE id=?');
    $statement->execute([(int)$_GET['edit']]);
    $edit=$statement->fetch()?:null;
    if($edit){$statement=$pdo->prepare('SELECT image,sort_order FROM news_images WHERE news_id=? ORDER BY sort_order,id');$statement->execute([(int)$edit['id']]);$existingImages=$statement->fetchAll();}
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
                $galleryStatement=$pdo->prepare('SELECT image FROM news_images WHERE news_id=?');$galleryStatement->execute([$id]);$images=$galleryStatement->fetchAll(PDO::FETCH_COLUMN);
                $pdo->prepare('DELETE FROM news WHERE id=?')->execute([$id]);
                foreach(array_unique(array_merge([(string)$image],$images)) as $storedImage)if($storedImage!=='')delete_stored_image($storedImage);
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
            $countStatement=$pdo->prepare('SELECT COUNT(*) FROM news_images WHERE news_id=?');$countStatement->execute([$id]);$existingCount=(int)$countStatement->fetchColumn();
            $newImages=upload_news_images('images',max(0,12-$existingCount));
            $image=(string)$oldImage!==''?(string)$oldImage:($newImages[0]??'');
            $statement=$pdo->prepare('UPDATE news SET body_en=?,body_ru=?,image=? WHERE id=?');
            $statement->execute([$bodyEn,$bodyRu,$image,$id]);
            if($newImages){$sortStatement=$pdo->prepare('SELECT COALESCE(MAX(sort_order),-1)+1 FROM news_images WHERE news_id=?');$sortStatement->execute([$id]);$sort=(int)$sortStatement->fetchColumn();$insertImage=$pdo->prepare('INSERT INTO news_images(news_id,image,sort_order) VALUES(?,?,?)');foreach($newImages as $newImage)$insertImage->execute([$id,$newImage,$sort++]);$pdo->prepare('UPDATE news SET updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$id]);}
        }else{
            $newImages=upload_news_images('images');$image=$newImages[0]??'';
            $statement=$pdo->prepare('INSERT INTO news(body_en,body_ru,image) VALUES(?,?,?)');
            $statement->execute([$bodyEn,$bodyRu,$image]);
            $id=(int)$pdo->lastInsertId();if($newImages){$insertImage=$pdo->prepare('INSERT INTO news_images(news_id,image,sort_order) VALUES(?,?,?)');foreach($newImages as $sort=>$newImage)$insertImage->execute([$id,$newImage,$sort]);}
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
            $statement=$pdo->prepare('SELECT image,sort_order FROM news_images WHERE news_id=? ORDER BY sort_order,id');$statement->execute([$edit['id']]);$existingImages=$statement->fetchAll();
        }
    }
}
$items=$pdo->query('SELECT n.*,COUNT(ni.id) AS image_count FROM news n LEFT JOIN news_images ni ON ni.news_id=n.id GROUP BY n.id,n.body_en,n.body_ru,n.image,n.created_at,n.updated_at ORDER BY n.created_at DESC,n.id DESC')->fetchAll();
$editing=!empty($edit['id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>News | EVE Admin</title>
  <link rel="stylesheet" href="admin.css?v=20261229-3">
  <link rel="stylesheet" href="news.css?v=20261229-4">
</head>
<body class="admin-news-page">
  <header class="top"><div class="wrap"><b>EVE TOUR <span>/</span> News</b><a href="index.php">← Admin overview</a></div></header>
  <main class="news-admin-shell">
    <section class="news-admin-heading"><div><span class="news-admin-kicker">CONTENT STUDIO</span><h1>News</h1><p>Write in English and Russian, then add up to 12 photos in the order you want them shown. Photos are optional.</p></div><div class="news-total"><strong><?=count($items)?></strong><span>published updates</span></div></section>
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
          <label for="news-images">Story photos</label>
          <?php if(!empty($edit['image'])):?><img class="news-form-preview" id="news-preview" data-has-current="1" src="<?=e(site_image($edit['image']))?>" alt="Current news image"><div class="news-form-cover is-hidden" id="news-cover-preview" aria-hidden="true"></div><?php else:?><img class="news-form-preview is-hidden" id="news-preview" data-has-current="0" src="" alt="Selected news image preview"><div class="news-form-cover" id="news-cover-preview" aria-hidden="true"><span>EVE TOUR · AZERBAIJAN</span><strong>FIELD<br>NOTES</strong><i>01</i></div><?php endif;?>
          <?php if($existingImages):?><div class="news-existing-gallery" aria-label="Current photos"><?php foreach($existingImages as $photo):if((string)$photo['image']===(string)($edit['image']??''))continue;?><img src="<?=e(site_image($photo['image']))?>" alt="Current story photo" loading="lazy"><?php endforeach;?></div><?php endif;?>
          <label class="news-photo-picker" id="news-photo-picker" data-existing-count="<?=count($existingImages)?>">
            <input id="news-images" class="news-file-input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="news-image-hint">
            <span class="news-picker-icon" aria-hidden="true">↗</span>
            <strong>Add photos to this story</strong>
            <span class="news-picker-copy">Choose several at once or drop them here. They will appear in this order.</span>
            <span class="news-picker-button">Browse photos <span aria-hidden="true">＋</span></span>
            <span class="news-picker-limit">Up to 12 photos per story</span>
          </label>
          <div id="news-upload-preview" class="news-upload-preview" aria-live="polite"></div>
          <p id="news-upload-status" class="news-upload-status" role="status"></p>
          <p id="news-image-hint" class="news-hint">JPG, PNG or WebP. On edit, new photos are added after the existing carousel images.</p>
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
    const fileInput=document.getElementById('news-images');
    const preview=document.getElementById('news-preview');
    const coverPreview=document.getElementById('news-cover-preview');
    const galleryPreview=document.getElementById('news-upload-preview');
    const picker=document.getElementById('news-photo-picker');
    const selectedStatus=document.getElementById('news-upload-status');
    const maxNewPhotos=Math.max(0,12-Number(picker?.dataset.existingCount||0));
    let selectedFiles=[];
    function syncSelectedFiles(){const transfer=new DataTransfer();selectedFiles.forEach(file=>transfer.items.add(file));if(fileInput)fileInput.files=transfer.files}
    function renderSelectedFiles(){
      if(!galleryPreview)return;galleryPreview.replaceChildren();
      selectedFiles.forEach((file,index)=>{
        const tile=document.createElement('figure');tile.className='news-selected-photo';tile.draggable=true;tile.dataset.index=String(index);
        const image=document.createElement('img');image.src=URL.createObjectURL(file);image.alt=`Selected photo ${index+1}`;
        const number=document.createElement('span');number.className='news-selected-number';number.textContent=String(index+1).padStart(2,'0');
        const tools=document.createElement('div');tools.className='news-selected-tools';
        const moveUp=document.createElement('button');moveUp.type='button';moveUp.textContent='←';moveUp.title='Move photo earlier';moveUp.setAttribute('aria-label',`Move photo ${index+1} earlier`);moveUp.disabled=index===0;
        moveUp.addEventListener('click',()=>{[selectedFiles[index-1],selectedFiles[index]]=[selectedFiles[index],selectedFiles[index-1]];syncSelectedFiles();renderSelectedFiles()});
        const moveDown=document.createElement('button');moveDown.type='button';moveDown.textContent='→';moveDown.title='Move photo later';moveDown.setAttribute('aria-label',`Move photo ${index+1} later`);moveDown.disabled=index===selectedFiles.length-1;
        moveDown.addEventListener('click',()=>{[selectedFiles[index+1],selectedFiles[index]]=[selectedFiles[index],selectedFiles[index+1]];syncSelectedFiles();renderSelectedFiles()});
        const remove=document.createElement('button');remove.type='button';remove.textContent='×';remove.title='Remove photo';remove.setAttribute('aria-label',`Remove photo ${index+1}`);
        remove.addEventListener('click',()=>{selectedFiles.splice(index,1);syncSelectedFiles();renderSelectedFiles()});
        tools.append(moveUp,moveDown,remove);tile.append(image,number,tools);galleryPreview.append(tile);
      });
      galleryPreview.dataset.count=selectedFiles.length?`${selectedFiles.length} selected · ${Number(picker?.dataset.existingCount||0)+selectedFiles.length}/12 total`:'';
      if(selectedStatus)selectedStatus.textContent=selectedFiles.length?`${selectedFiles.length} photo${selectedFiles.length===1?'':'s'} ready to add.`:'';
      if(preview&&selectedFiles.length&&preview.dataset.hasCurrent!=='1'){preview.src=URL.createObjectURL(selectedFiles[0]);preview.classList.remove('is-hidden');coverPreview?.classList.add('is-hidden')}
      else if(preview&&!selectedFiles.length&&preview.dataset.hasCurrent!=='1'){preview.classList.add('is-hidden');coverPreview?.classList.remove('is-hidden')}
    }
    function addSelectedFiles(incoming){
      const unique=new Set(selectedFiles.map(file=>`${file.name}:${file.size}:${file.lastModified}`));
      const additions=Array.from(incoming).filter(file=>{const key=`${file.name}:${file.size}:${file.lastModified}`;if(!file.type.startsWith('image/')||unique.has(key))return false;unique.add(key);return true});
      const room=Math.max(0,maxNewPhotos-selectedFiles.length);
      selectedFiles=selectedFiles.concat(additions.slice(0,room));syncSelectedFiles();renderSelectedFiles();
      if(selectedStatus&&additions.length>room)selectedStatus.textContent=`Only ${maxNewPhotos} new photo${maxNewPhotos===1?'':'s'} can be added to this story.`;
    }
    fileInput?.addEventListener('change',()=>addSelectedFiles(fileInput.files||[]));
    picker?.addEventListener('dragover',event=>{event.preventDefault();picker.classList.add('is-dragging')});
    picker?.addEventListener('dragleave',event=>{if(!picker.contains(event.relatedTarget))picker.classList.remove('is-dragging')});
    picker?.addEventListener('drop',event=>{event.preventDefault();picker.classList.remove('is-dragging');addSelectedFiles(event.dataTransfer?.files||[])});
    galleryPreview?.addEventListener('dragstart',event=>{const tile=event.target.closest('.news-selected-photo');if(tile)event.dataTransfer.setData('text/plain',tile.dataset.index)});
    galleryPreview?.addEventListener('dragover',event=>{if(event.target.closest('.news-selected-photo'))event.preventDefault()});
    galleryPreview?.addEventListener('drop',event=>{const tile=event.target.closest('.news-selected-photo');if(!tile)return;event.preventDefault();const from=Number(event.dataTransfer.getData('text/plain'));const to=Number(tile.dataset.index);if(from===to||!Number.isInteger(from)||!Number.isInteger(to))return;const [moved]=selectedFiles.splice(from,1);selectedFiles.splice(to,0,moved);syncSelectedFiles();renderSelectedFiles()});
  </script>
</body>
</html>
