<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/i18n.php';
function e($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function setting($key,$default=''){
 global $pdo; static $cache=[]; if(array_key_exists($key,$cache)) return $cache[$key];
 $st=$pdo->prepare('SELECT value FROM settings WHERE name=? LIMIT 1'); $st->execute([$key]); return $cache[$key]=$st->fetchColumn() ?: $default;
}
function save_setting($key,$value){
 global $pdo;
 $pdo->prepare('INSERT INTO settings(name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)')->execute([$key,$value]);
}
require_once __DIR__.'/storage.php';
function ensure_news_table(){
 global $pdo; static $ready=false;
 if($ready) return;
 $pdo->exec("CREATE TABLE IF NOT EXISTS news (id INT AUTO_INCREMENT PRIMARY KEY, body_en TEXT NOT NULL, body_ru TEXT NOT NULL, image VARCHAR(255) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("CREATE TABLE IF NOT EXISTS news_comments (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, news_id INT NOT NULL, parent_id BIGINT UNSIGNED NULL, author_name VARCHAR(80) NOT NULL, body TEXT NOT NULL, locale VARCHAR(2) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_news_comments_news_locale (news_id, locale, created_at), INDEX idx_news_comments_parent (parent_id), CONSTRAINT fk_news_comments_news FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE, CONSTRAINT fk_news_comments_parent FOREIGN KEY (parent_id) REFERENCES news_comments(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $commentColumns=$pdo->query('SHOW COLUMNS FROM news_comments')->fetchAll(PDO::FETCH_COLUMN);
 if(!in_array('parent_id',$commentColumns,true))$pdo->exec('ALTER TABLE news_comments ADD COLUMN parent_id BIGINT UNSIGNED NULL AFTER news_id, ADD INDEX idx_news_comments_parent (parent_id), ADD CONSTRAINT fk_news_comments_parent FOREIGN KEY (parent_id) REFERENCES news_comments(id) ON DELETE CASCADE');
 $pdo->exec("CREATE TABLE IF NOT EXISTS news_comment_likes (comment_id BIGINT UNSIGNED NOT NULL, ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(comment_id,ip_hash), INDEX idx_news_comment_likes_comment (comment_id), CONSTRAINT fk_news_comment_likes_comment FOREIGN KEY (comment_id) REFERENCES news_comments(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("CREATE TABLE IF NOT EXISTS news_images (id INT AUTO_INCREMENT PRIMARY KEY, news_id INT NOT NULL, image VARCHAR(255) NOT NULL, sort_order INT NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_news_images_news_order (news_id,sort_order,id), CONSTRAINT fk_news_images_news FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
 $pdo->exec("INSERT INTO news_images(news_id,image,sort_order) SELECT n.id,n.image,0 FROM news n WHERE n.image<>'' AND NOT EXISTS (SELECT 1 FROM news_images ni WHERE ni.news_id=n.id)");
 $ready=true;
}
function news_client_ip(){
 $candidate=trim((string)($_SERVER['HTTP_X_REAL_IP']??''));
 if(filter_var($candidate,FILTER_VALIDATE_IP)!==false)return $candidate;
 $candidate=trim((string)($_SERVER['REMOTE_ADDR']??''));
 return filter_var($candidate,FILTER_VALIDATE_IP)!==false?$candidate:'';
}
function news_client_ip_hash(){
 $secret=(string)getenv('EVE_COMMENT_IP_SECRET');$ip=news_client_ip();
 if($secret===''||$ip==='')return null;
 return hash_hmac('sha256',$ip,$secret);
}
function site_image($path,$fallback='assets/img/placeholder.svg'){
 $relative=str_replace('\\','/',trim((string)$path));
 $asset=static fn($value)=>str_starts_with((string)$value,'/')?(string)$value:'/'.ltrim((string)$value,'/');
 if(str_starts_with($relative,'s3://')){
  $key=substr($relative,5);if(!valid_bucket_image_key($key))return $asset($fallback);
  return '/media.php?key='.rawurlencode($key);
 }
 if($relative==='' || str_starts_with($relative,'/') || preg_match('~(?:^|/)\.\.(?:/|$)~',$relative)) return $asset($fallback);
 return is_file(dirname(__DIR__).'/'.$relative) ? $asset($relative) : $asset($fallback);
}
function public_tour_content(array $tour): array{
 $titleEn=trim((string)(($tour['title_en']??'')?:($tour['title']??'')));
 $titleRu=trim((string)($tour['title_ru']??''));
 $descriptionEn=trim((string)(($tour['description_en']??'')?:($tour['description']??'')));
 $descriptionRu=trim((string)($tour['description_ru']??''));
 $normalTitle=strtolower(trim((string)preg_replace('/[^a-z0-9]+/i',' ',$titleEn)));
 $fallbacks=[
  'azerbaijan tour transport'=>[
   'title_en'=>'Azerbaijan Tours by Car: Guba, Shahdag, Gabala & Sheki',
   'title_ru'=>'Туры по Азербайджану на автомобиле: Губа, Шахдаг, Габала и Шеки',
   'description_en'=>'Travel from Baku to the destinations listed for this trip: Guba, Shahdag, Gabala and Sheki. The listing mentions Mercedes-Benz Vito and Viano vehicles. Contact EVE Tour Team to confirm the route, schedule, availability and current price.',
   'description_ru'=>'Путешествуйте из Баку по направлениям этого тура: Губа, Шахдаг, Габала и Шеки. В описании указаны автомобили Mercedes-Benz Vito и Viano. Уточните у EVE Tour Team маршрут, расписание, наличие и актуальную цену.',
  ],
  'sheki tour'=>[
   'title_en'=>'Sheki Tour in Azerbaijan',
   'title_ru'=>'Экскурсия в Шеки, Азербайджан',
   'description_en'=>'Explore Sheki with EVE Tour Team. Contact us to confirm the current route, duration, transport, guide language, availability and price for your preferred date.',
   'description_ru'=>'Посетите Шеки вместе с EVE Tour Team. Свяжитесь с нами, чтобы уточнить маршрут, длительность, транспорт, язык гида, наличие мест и цену на выбранную дату.',
  ],
  'group tours'=>[
   'title_en'=>'Group Tours in Baku and Azerbaijan',
   'title_ru'=>'Групповые туры по Баку и Азербайджану',
   'description_en'=>'Ask EVE Tour Team about currently available group tours. We can confirm destinations, dates, group size, what is included and the current price before you book.',
   'description_ru'=>'Уточните у EVE Tour Team, какие групповые туры доступны сейчас. До бронирования мы подтвердим направления, даты, размер группы, включённые услуги и актуальную цену.',
  ],
  'absheron gobsutan'=>[
   'title_en'=>'Absheron and Gobustan Tour',
   'title_ru'=>'Экскурсия на Апшерон и в Гобустан',
   'description_en'=>'Explore the Absheron Peninsula and Gobustan with EVE Tour Team. Contact us to confirm the included stops, duration, transport, guide language, availability and price for your date.',
   'description_ru'=>'Посетите Апшеронский полуостров и Гобустан вместе с EVE Tour Team. Уточните список остановок, длительность, транспорт, язык гида, наличие мест и цену на выбранную дату.',
  ],
  'baku city tour'=>[
   'title_en'=>'Baku City Tour',
   'title_ru'=>'Экскурсия по Баку',
   'description_en'=>'Explore Baku on a city tour with EVE Tour Team. Contact us to confirm the sights, duration, pickup details, guide language, availability and price for your date.',
   'description_ru'=>'Познакомьтесь с Баку на городской экскурсии от EVE Tour Team. Уточните достопримечательности, длительность, детали встречи, язык гида, наличие мест и цену на выбранную дату.',
  ],
  'gabala tour'=>[
   'title_en'=>'Gabala Tour in Azerbaijan',
   'title_ru'=>'Тур в Габалу, Азербайджан',
   'description_en'=>'Plan a trip to Gabala with EVE Tour Team. Contact us to confirm the route, duration, transport, guide language, availability and current price for your preferred date.',
   'description_ru'=>'Запланируйте поездку в Габалу вместе с EVE Tour Team. Уточните маршрут, длительность, транспорт, язык гида, наличие мест и актуальную цену на выбранную дату.',
  ],
  'guba tour'=>[
   'title_en'=>'Guba Tour in Azerbaijan',
   'title_ru'=>'Тур в Губу, Азербайджан',
   'description_en'=>'Plan a trip to Guba with EVE Tour Team. Contact us to confirm the route, duration, transport, guide language, availability and current price for your preferred date.',
   'description_ru'=>'Запланируйте поездку в Губу вместе с EVE Tour Team. Уточните маршрут, длительность, транспорт, язык гида, наличие мест и актуальную цену на выбранную дату.',
  ],
  'shahdag tour'=>[
   'title_en'=>'Shahdag Mountain Tour',
   'title_ru'=>'Тур в Шахдаг',
   'description_en'=>'Plan a trip to Shahdag with EVE Tour Team. Contact us to confirm the route, duration, transport, available activities and current price for your preferred date.',
   'description_ru'=>'Запланируйте поездку в Шахдаг вместе с EVE Tour Team. Уточните маршрут, длительность, транспорт, доступные занятия и актуальную цену на выбранную дату.',
  ],
 ];
 $fallback=null;
 foreach($fallbacks as $needle=>$candidate){if(str_contains($normalTitle,$needle)){$fallback=$candidate;break;}}
 if($fallback){
  if($normalTitle==='azerbaijan tour transport guba shahdag gabala sheki mercedes vito viano baku')$titleEn=$fallback['title_en'];
  if($normalTitle==='absheron gobsutan tour')$titleEn=$fallback['title_en'];
  $hasBilingualAdminContent=$titleRu!==''||$descriptionRu!=='';
  if($titleRu==='')$titleRu=$fallback['title_ru'];
  $plainDescription=trim((string)preg_replace('/\s+/u',' ',strip_tags($descriptionEn)));
  $genericEnglish=['nature, viewpoints and local experiences.','museums, heritage and authentic local stories.'];
  if($plainDescription===''||in_array(strtolower($plainDescription),$genericEnglish,true)||preg_match('/^(?:sdfsdf|3ererw|qweqe)$/i',$plainDescription)||(!$hasBilingualAdminContent&&strlen($plainDescription)<70))$descriptionEn=$fallback['description_en'];
  $plainRussian=trim((string)preg_replace('/\s+/u',' ',strip_tags($descriptionRu)));
  if($plainRussian===''||$plainRussian===$plainDescription||(!$hasBilingualAdminContent&&strlen($plainRussian)<70))$descriptionRu=$fallback['description_ru'];
 }
 $plainEn=trim((string)preg_replace('/\s+/u',' ',strip_tags($descriptionEn)));
 $plainRu=trim((string)preg_replace('/\s+/u',' ',strip_tags($descriptionRu)));
 return [
  'title_en'=>$titleEn,
  'title_ru'=>$titleRu,
  'description_en'=>$descriptionEn,
  'description_ru'=>$descriptionRu,
  'display_title'=>$titleRu!==''?$titleRu:$titleEn,
  'display_description'=>$descriptionRu!==''?$descriptionRu:$descriptionEn,
  'index_en'=>$titleEn!==''&&strlen($plainEn)>=70,
  'index_ru'=>$titleRu!==''&&strlen($plainRu)>=70&&$titleRu!==$titleEn&&$plainRu!==$plainEn,
 ];
}
function ensure_generated_id_columns(){
 global $pdo;
 static $checked=false;
 if($checked) return;
 $checked=true;

 $migration='generated_ids_auto_increment_v1';
 $lock='evetour_generated_ids_auto_increment_v1';
 $lockHeld=false;
 try{
  $tableExists=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='settings'");
  $tableExists->execute();
  if((int)$tableExists->fetchColumn()===0) return;

  $done=$pdo->prepare('SELECT value FROM settings WHERE name=? LIMIT 1');
  $done->execute([$migration]);
  if($done->fetchColumn()==='1') return;

  $lockHeld=(int)$pdo->query("SELECT GET_LOCK('{$lock}',10)")->fetchColumn()===1;
  if(!$lockHeld) throw new RuntimeException('Could not acquire the database schema migration lock.');

  $done->execute([$migration]);
  if($done->fetchColumn()==='1') return;

  $tables=['admins','settings','hero_images','tours','reviews','contact_messages'];
  $marks=implode(',',array_fill(0,count($tables),'?'));
  $query=$pdo->prepare("SELECT TABLE_NAME,COLUMN_TYPE,EXTRA,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='id' AND TABLE_NAME IN ({$marks})");
  $query->execute($tables);
  foreach($query->fetchAll() as $column){
   if(stripos($column['EXTRA'],'auto_increment')!==false) continue;
   $type=strtolower($column['COLUMN_TYPE']);
   if(!preg_match('/^(tinyint|smallint|mediumint|int|bigint)(?:\\(\\d+\\))?(?: unsigned)?$/',$type)){
    throw new RuntimeException('Unsupported id column type in table '.$column['TABLE_NAME'].'.');
   }
   $table=str_replace('`','',$column['TABLE_NAME']);
   if(in_array($column['COLUMN_KEY'],['PRI','UNI'],true)){
    $pdo->exec("ALTER TABLE `{$table}` MODIFY `id` {$type} NOT NULL AUTO_INCREMENT");
   }else{
    if($pdo->query("SELECT 1 FROM `{$table}` WHERE `id` IS NULL LIMIT 1")->fetchColumn()){
     throw new RuntimeException('Cannot safely migrate the id column in table '.$table.': it contains NULL values.');
    }
    if($pdo->query("SELECT 1 FROM `{$table}` GROUP BY `id` HAVING COUNT(*)>1 LIMIT 1")->fetchColumn()){
     throw new RuntimeException('Cannot safely migrate the id column in table '.$table.': it contains duplicate values.');
    }
    $index='uq_evetour_'.$table.'_id';
    $pdo->exec("ALTER TABLE `{$table}` MODIFY `id` {$type} NOT NULL AUTO_INCREMENT, ADD UNIQUE KEY `{$index}` (`id`)");
   }
  }

  $pdo->prepare('INSERT INTO settings(name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)')->execute([$migration,'1']);
 }finally{
  if($lockHeld) $pdo->query("SELECT RELEASE_LOCK('{$lock}')");
 }
}
function admin_required(){ if(empty($_SESSION['admin_id'])){ header('Location: login.php'); exit; } }
function save_uploaded_image($f,$section='misc',$slot=null){
 if($f['error']!==UPLOAD_ERR_OK){
  $errors=[
   UPLOAD_ERR_INI_SIZE=>'The image exceeds the server upload limit.',
   UPLOAD_ERR_FORM_SIZE=>'Image is larger than the allowed size.',
   UPLOAD_ERR_PARTIAL=>'The image was only partially uploaded. Please try again.',
   UPLOAD_ERR_NO_FILE=>'Please choose an image file.',
   UPLOAD_ERR_NO_TMP_DIR=>'Server temporary upload folder is missing.',
   UPLOAD_ERR_CANT_WRITE=>'Server could not write the uploaded image.',
   UPLOAD_ERR_EXTENSION=>'Image upload was stopped by a server extension.'
  ];
  throw new Exception($errors[$f['error']] ?? 'Image upload failed.');
 }
 if(!is_uploaded_file($f['tmp_name'])) throw new Exception('The uploaded image is invalid. Please try again.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $map=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if(!isset($map[$mime])) throw new Exception('Only JPG, PNG and WebP images are allowed.');
 $section=preg_match('/^(reviews|tours|hero|news)$/',$section)?$section:'misc';
 $suffix=$slot!==null?preg_replace('/[^a-zA-Z0-9_-]/','',(string)$slot):bin2hex(random_bytes(8));
 $name=$section.'_'.$suffix.'.'.$map[$mime];
 if(getenv('EVE_S3_BUCKET')){
  $key=$section.'/'.$name;$bytes=file_get_contents($f['tmp_name']);if($bytes===false)throw new Exception('Uploaded image could not be read.');
  bucket_request('PUT',$key,$bytes,$mime);
  foreach(['jpg','png','webp'] as $ext)if($ext!==$map[$mime])try{bucket_request('DELETE',$section.'/'.$section.'_'.$suffix.'.'.$ext);}catch(Throwable $e){}
  return 's3://'.$key;
 }
 $dir=__DIR__.'/../uploads/'.$section;
 if(!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)) throw new Exception('Upload folder could not be created.');
 if(!is_writable($dir)) throw new Exception('Upload folder is not writable. Please check the uploads folder permissions.');
 if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) throw new Exception('Image could not be saved. Please check uploads folder permissions.');
 return 'uploads/'.$section.'/'.$name;
}
function upload_image($field,$old=null,$section='misc',$slot=null){
 if(empty($_FILES[$field]['name'])) return $old;
 if(!isset($_FILES[$field]) || !is_array($_FILES[$field])) throw new Exception('Image upload data was not received.');
 return save_uploaded_image($_FILES[$field],$section,$slot);
}
function upload_images($field,$section='hero',$startSlot=1){
 if(empty($_FILES[$field]['name']) || !is_array($_FILES[$field]['name'])) return [];
 $files=$_FILES[$field]; $images=[];
 foreach($files['name'] as $i=>$name){
  if($name==='') continue;
  $images[]=save_uploaded_image(['name'=>$name,'type'=>$files['type'][$i]??'', 'tmp_name'=>$files['tmp_name'][$i]??'', 'error'=>$files['error'][$i]??UPLOAD_ERR_NO_FILE, 'size'=>$files['size'][$i]??0],$section,($startSlot+$i));
 }
 return $images;
}
function upload_news_images($field='images',$limit=12){
 if(empty($_FILES[$field]['name'])||!is_array($_FILES[$field]['name']))return [];
 $files=$_FILES[$field];$images=[];$total=count($files['name']);$selected=count(array_filter($files['name'],static fn($name)=>trim((string)$name)!==''));
 if($selected>$limit)throw new RuntimeException('A news story can have up to 12 photos.');
 try{for($i=0;$i<$total;$i++){
  $name=(string)($files['name'][$i]??'');if($name==='')continue;
  $file=['name'=>$name,'type'=>$files['type'][$i]??'','tmp_name'=>$files['tmp_name'][$i]??'','error'=>$files['error'][$i]??UPLOAD_ERR_NO_FILE,'size'=>$files['size'][$i]??0];
  $images[]=save_uploaded_image($file,'news');
 }}catch(Throwable $error){foreach($images as $image)delete_stored_image($image);throw $error;}
 return $images;
}
ensure_generated_id_columns();
