<?php
require __DIR__.'/../includes/functions.php';
admin_required();

if (empty($_SESSION['tours_csrf'])) $_SESSION['tours_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['tours_csrf'];
$edit = null;
$error = '';
$saved = isset($_GET['saved']);

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM tours WHERE id = ?');
    $statement->execute([(int)$_GET['edit']]);
    $edit = $statement->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
            throw new RuntimeException('Seans təsdiqi keçərsizdir. Səhifəni yeniləyib yenidən cəhd edin.');
        }

        if (($_POST['action'] ?? '') === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $statement = $pdo->prepare('SELECT image FROM tours WHERE id = ?');
            $statement->execute([$id]);
            $image = $statement->fetchColumn();
            if ($image !== false) {
                $pdo->prepare('DELETE FROM tours WHERE id = ?')->execute([$id]);
                delete_stored_image($image);
            }
            header('Location: tours.php?saved=deleted');
            exit;
        }

        $id = (int)($_POST['id'] ?? 0);
        $titleEn = trim((string)($_POST['title_en'] ?? $_POST['title'] ?? ''));
        $titleRu = trim((string)($_POST['title_ru'] ?? ''));
        $descriptionEn = trim((string)($_POST['description_en'] ?? ''));
        $descriptionRu = trim((string)($_POST['description_ru'] ?? ''));
        $price = trim((string)($_POST['price'] ?? ''));
        if ($titleEn === '' || mb_strlen($titleEn) > 255 || mb_strlen($titleRu) > 255) throw new RuntimeException('EN tur adı boş olmamalı, EN/RU adlar 255 simvoldan uzun olmamalıdır.');
        if (!$id && empty($_FILES['image']['name'])) throw new RuntimeException('Yeni tur üçün şəkil seçin.');

        if ($id) {
            $statement = $pdo->prepare('SELECT image FROM tours WHERE id = ?');
            $statement->execute([$id]);
            $oldImage = $statement->fetchColumn();
            if ($oldImage === false) throw new RuntimeException('Redaktə ediləcək tur tapılmadı.');
            $image = upload_image('image', $oldImage, 'tours', $id);
            $statement = $pdo->prepare('UPDATE tours SET title = ?, title_en = ?, title_ru = ?, description = ?, description_en = ?, description_ru = ?, price = ?, image = ? WHERE id = ?');
            $statement->execute([$titleEn, $titleEn, $titleRu, $descriptionEn, $descriptionEn, $descriptionRu, $price, $image, $id]);
        } else {
            $image = upload_image('image', null, 'tours');
            $sortOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM tours')->fetchColumn();
            $statement = $pdo->prepare('INSERT INTO tours(title, title_en, title_ru, description, description_en, description_ru, price, image, sort_order) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$titleEn, $titleEn, $titleRu, $descriptionEn, $descriptionEn, $descriptionRu, $price, $image, $sortOrder]);
        }

        header('Location: tours.php?saved=1');
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
        if (($_POST['action'] ?? '') !== 'delete') {
            $edit = [
                'id' => (int)($_POST['id'] ?? 0),
                'title' => (string)($_POST['title_en'] ?? $_POST['title'] ?? ''),
                'title_en' => (string)($_POST['title_en'] ?? $_POST['title'] ?? ''),
                'title_ru' => (string)($_POST['title_ru'] ?? ''),
                'description' => (string)($_POST['description_en'] ?? ''),
                'description_en' => (string)($_POST['description_en'] ?? ''),
                'description_ru' => (string)($_POST['description_ru'] ?? ''),
                'price' => (string)($_POST['price'] ?? ''),
                'image' => '',
            ];
            if ($edit['id']) {
                $statement = $pdo->prepare('SELECT image FROM tours WHERE id = ?');
                $statement->execute([$edit['id']]);
                $edit['image'] = (string)$statement->fetchColumn();
            }
        }
    }
}

$items = $pdo->query('SELECT * FROM tours ORDER BY sort_order, id')->fetchAll();
$editing = !empty($edit['id']);
$imageRequired = !$editing || empty($edit['image']);
$editPublic = $edit ? public_tour_content($edit) : [];
$titleEnValue = $edit ? ($edit['title_en'] ?: $edit['title'] ?: $editPublic['title_en']) : '';
$titleRuValue = $edit ? ($edit['title_ru'] ?: $editPublic['title_ru']) : '';
$descriptionEnValue = $edit ? ($editPublic['description_en'] ?: $edit['description_en'] ?: $edit['description']) : '';
$descriptionRuValue = $edit ? ($editPublic['description_ru'] ?: $edit['description_ru']) : '';
?>
<!doctype html>
<html lang="az">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Turlar | EVE Admin</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    :root{--tour-ink:#122b3a;--tour-muted:#71818c;--tour-line:#e1e8ed;--tour-surface:#fff;--tour-bg:#f4f7fa;--tour-accent:#0d8bc5;--tour-danger:#bd4d4d}
    body.tours-page{background:var(--tour-bg);color:var(--tour-ink);font-family:Inter,"Segoe UI",Arial,sans-serif}
    .tours-page .top{background:var(--tour-ink);padding:15px 0}.tours-page .top .wrap{align-items:center}.tours-page .top b{font-size:15px;letter-spacing:.02em}.tours-page .top a{color:#d9e9f1!important;font-size:13px}
    .tours-shell{width:min(1440px,94%);margin:0 auto;padding:34px 0 54px}.tours-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:25px}.tours-heading h1{font-size:clamp(27px,4vw,36px);letter-spacing:-.035em;margin:4px 0 7px}.tours-heading p{margin:0;color:var(--tour-muted);font-size:14px}.eyebrow{font-size:11px;text-transform:uppercase;letter-spacing:.14em;font-weight:750;color:var(--tour-accent)}
    .tour-count{display:flex;gap:9px;align-items:center;background:#e8f5fb;border:1px solid #d0eaf5;padding:11px 15px;border-radius:12px;color:#23627b;font-size:13px;font-weight:650;white-space:nowrap}.tour-count strong{font-size:18px;color:var(--tour-ink)}
    .tours-layout{display:grid;grid-template-columns:minmax(290px,360px) minmax(0,1fr);gap:23px;align-items:start}.tour-panel{background:var(--tour-surface);border:1px solid var(--tour-line);border-radius:16px;box-shadow:0 8px 28px #18354a08;overflow:hidden}.tour-panel-head{padding:20px 22px;border-bottom:1px solid var(--tour-line)}.tour-panel-head h2{margin:0;font-size:17px}.tour-panel-head p{margin:6px 0 0;color:var(--tour-muted);font-size:12px;line-height:1.5}.tour-form{padding:20px 22px}.tour-form label{display:block;margin:0 0 7px;font-size:12px;font-weight:700;color:#344b59}.tour-form input[type=text],.tour-form input[type=number],.tour-form textarea,.tour-search{width:100%;border:1px solid #d6e0e6;border-radius:9px;background:#fff;color:var(--tour-ink);font:inherit;font-size:13px;padding:11px 12px;margin:0 0 16px;outline:none;transition:border-color .15s,box-shadow .15s}.tour-form input:focus,.tour-form textarea:focus,.tour-search:focus{border-color:#58b4d6;box-shadow:0 0 0 3px #0d8bc51c}.tour-form textarea{min-height:132px;resize:vertical;line-height:1.55}.field-hint{font-size:11px;color:var(--tour-muted);margin:-9px 0 14px}.tour-upload{display:flex;align-items:center;gap:12px;padding:13px;border:1px dashed #abc5d2;border-radius:11px;background:#f8fbfd;margin-bottom:16px}.tour-upload input{min-width:0;width:100%;font-size:11px;color:var(--tour-muted)}.upload-icon{display:grid;place-items:center;flex:none;width:36px;height:36px;border-radius:9px;background:#e8f5fb;color:var(--tour-accent);font-size:18px}.tour-preview{display:block;width:100%;max-height:170px;object-fit:cover;border-radius:10px;margin:0 0 16px;background:#edf2f5}.tour-form-grid{display:grid;grid-template-columns:1fr 105px;gap:12px}.tour-actions{display:flex;gap:9px;align-items:center;margin-top:3px}.tours-page .button{border-radius:9px;background:var(--tour-ink);font-weight:650;font-size:12px;padding:11px 15px}.tours-page .button:hover{filter:brightness(1.12)}.tour-button-primary{background:var(--tour-accent)!important}.tour-button-quiet{color:var(--tour-muted);font-size:12px;padding:10px 4px}.tour-error,.tour-success{margin:16px 22px 0;padding:11px 13px;border-radius:9px;font-size:12px;line-height:1.5}.tour-error{background:#fff0f0;color:#993c3c;border:1px solid #f2cece}.tour-success{background:#eef9f3;color:#276b48;border:1px solid #d1ebdd}
    .tour-list-head{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:18px 20px;border-bottom:1px solid var(--tour-line)}.tour-list-head h2{font-size:17px;margin:0}.tour-list-head .tour-search{width:min(270px,50%);margin:0}.tour-grid-modern{display:grid;grid-template-columns:repeat(auto-fill,minmax(225px,1fr));gap:15px;padding:16px}.tour-card-modern{min-width:0;border:1px solid var(--tour-line);border-radius:13px;background:#fff;overflow:hidden;transition:transform .16s,box-shadow .16s,border-color .16s}.tour-card-modern:hover{transform:translateY(-2px);box-shadow:0 12px 25px #18354a13;border-color:#c8dce5}.tour-card-image{display:block;width:100%;height:150px;object-fit:cover;background:#edf2f5}.tour-card-copy{padding:14px 14px 12px}.tour-card-copy h3{font-size:15px;line-height:1.35;margin:0}.tour-card-actions{display:flex;gap:8px;border-top:1px solid #edf1f3;padding:10px 14px}.tour-card-actions a,.tour-card-actions button{font:inherit;font-size:11px;font-weight:700;text-decoration:none;border:0;background:none;color:#286b86;padding:5px 2px;cursor:pointer}.tour-card-actions .delete-tour{color:var(--tour-danger);margin-left:auto}.tour-empty{grid-column:1/-1;text-align:center;padding:45px 15px;color:var(--tour-muted);font-size:13px}.tour-empty strong{display:block;color:var(--tour-ink);font-size:15px;margin-bottom:7px}.tours-page .danger{background:transparent}.hidden{display:none!important}
    @media(max-width:900px){.tours-layout{grid-template-columns:1fr}.tour-editor{max-width:none}.tour-grid-modern{grid-template-columns:repeat(auto-fill,minmax(210px,1fr))}}
    @media(max-width:560px){.tours-shell{width:92%;padding-top:24px}.tours-heading{align-items:flex-start;flex-direction:column}.tour-count{padding:8px 11px}.tour-list-head{align-items:stretch;flex-direction:column}.tour-list-head .tour-search{width:100%}.tour-grid-modern{grid-template-columns:1fr;padding:12px}.tour-card-image{height:190px}}
  </style>
</head>
<body class="tours-page">
  <header class="top"><div class="wrap"><b>EVE TOUR <span style="color:#67c6e7">/</span> İdarə paneli</b><a href="index.php">← Panelə qayıt</a></div></header>
  <main class="tours-shell">
    <section class="tours-heading">
      <div><div class="eyebrow">Məzmun idarəetməsi</div><h1>Turlar</h1><p>EN/RU tur məlumatlarını və şəklini buradan idarə edin.</p></div>
      <div class="tour-count"><strong><?=count($items)?></strong> tur qeydiyyatdadır</div>
    </section>

    <div class="tours-layout">
      <section class="tour-panel tour-editor" id="tour-editor">
        <div class="tour-panel-head"><h2><?=$editing?'Turu redaktə et':'Yeni tur əlavə et'?></h2><p>Tur detail səhifəsi üçün EN/RU başlıq, təsvir və qiyməti daxil edin.</p></div>
        <?php if($error):?><div class="tour-error" role="alert"><?=e($error)?></div><?php elseif($saved):?><div class="tour-success" role="status">Dəyişiklik saxlanıldı.</div><?php endif;?>
        <form class="tour-form" method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?=e($csrf)?>">
          <input type="hidden" name="id" value="<?=e($edit['id']??0)?>">
          <label for="tour-title-en">Turun adı (EN)</label>
          <input id="tour-title-en" type="text" name="title_en" maxlength="255" placeholder="Baku City Tour" value="<?=e($titleEnValue)?>" required>
          <label for="tour-title-ru">Turun adı (RU)</label>
          <input id="tour-title-ru" type="text" name="title_ru" maxlength="255" placeholder="Экскурсия по Баку" value="<?=e($titleRuValue)?>">

          <label for="tour-description-en">Tur təsviri (EN)</label>
          <textarea id="tour-description-en" name="description_en" rows="5" placeholder="Write a clear, original description of this tour."><?=e($descriptionEnValue)?></textarea>
          <div class="field-hint">Marşrut, müddət, görüş yeri və qiymətə daxil olan xidmətlər kimi təsdiqlənmiş detalları yazın.</div>

          <label for="tour-description-ru">Tur təsviri (RU)</label>
          <textarea id="tour-description-ru" name="description_ru" rows="5" placeholder="Добавьте подробное описание тура на русском языке."><?=e($descriptionRuValue)?></textarea>

          <label for="tour-price">Qiymət</label>
          <input id="tour-price" type="text" name="price" maxlength="100" placeholder="From €80" value="<?=e($edit['price']??'')?>">

          <label for="tour-image">Tur şəkli <?=$imageRequired?'':'(dəyişmək istəmirsinizsə boş saxlayın)'?></label>
          <?php if(!empty($edit['image'])):?><img class="tour-preview" src="<?=e(site_image($edit['image']))?>" alt="<?=e($edit['title']??'Tur şəkli')?>" id="tour-preview"><?php else:?><img class="tour-preview hidden" src="" alt="Seçilmiş tur şəklinin önizləməsi" id="tour-preview"><?php endif;?>
          <div class="tour-upload"><span class="upload-icon" aria-hidden="true">↥</span><input id="tour-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" <?=$imageRequired?'required':''?>></div>
          <div class="field-hint">JPG, PNG və ya WebP formatı.</div>

          <div class="tour-actions"><button class="button tour-button-primary" type="submit"><?=$editing?'Dəyişiklikləri saxla':'Turu əlavə et'?></button><?php if($editing):?><a class="tour-button-quiet" href="tours.php">Ləğv et</a><?php endif;?></div>
        </form>
      </section>

      <section class="tour-panel" aria-labelledby="tour-list-title">
        <div class="tour-list-head"><h2 id="tour-list-title">Tur kartları</h2><input class="tour-search" id="tour-search" type="search" placeholder="Tur axtar..." aria-label="Tur axtar"></div>
        <div class="tour-grid-modern" id="tour-grid">
          <?php if(!$items):?><div class="tour-empty"><strong>Hələ tur yoxdur</strong>Soldakı formadan ilk turunuzu əlavə edin.</div><?php endif;?>
          <?php foreach($items as $item):?>
            <article class="tour-card-modern" data-search="<?=e(strtolower(($item['title_en']?:$item['title']).' '.($item['title_ru']??'')))?>">
              <img class="tour-card-image" src="<?=e(site_image($item['image']??''))?>" alt="<?=e($item['title'])?>" loading="lazy">
              <div class="tour-card-copy"><h3><?=e($item['title_en']?:$item['title'])?></h3><?php if(!empty($item['title_ru'])):?><p lang="ru" style="margin:5px 0 0;color:#71818c;font-size:12px"><?=e($item['title_ru'])?></p><?php endif;?></div>
              <div class="tour-card-actions"><a href="?edit=<?=(int)$item['id']?>#tour-editor">Redaktə et</a><form method="post" onsubmit="return confirm('Bu turu silmək istədiyinizə əminsiniz?')"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$item['id']?>"><button class="delete-tour" type="submit">Sil</button></form></div>
            </article>
          <?php endforeach;?>
        </div>
      </section>
    </div>
  </main>
  <script>
    const search=document.getElementById('tour-search');
    search?.addEventListener('input',()=>{const value=search.value.trim().toLocaleLowerCase();document.querySelectorAll('.tour-card-modern').forEach(card=>{card.classList.toggle('hidden',!card.dataset.search.includes(value));});});
    const input=document.getElementById('tour-image'),preview=document.getElementById('tour-preview');
    input?.addEventListener('change',()=>{const file=input.files?.[0];if(!file||!preview)return;preview.src=URL.createObjectURL(file);preview.classList.remove('hidden');});
  </script>
</body>
</html>
