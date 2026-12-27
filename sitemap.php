<?php
require __DIR__.'/includes/functions.php';
header('Content-Type: application/xml; charset=UTF-8');
$base='https://evetour.az/';
$locales=['en','ru'];
$pages=[
    ['key'=>'home','path'=>'','label'=>'home'],
    ['key'=>'tours','path'=>'tours.php','label'=>'tours'],
    ['key'=>'news','path'=>'news.php','label'=>'news'],
];
foreach($pdo->query('SELECT * FROM tours ORDER BY id')->fetchAll() as $row){
    $content=public_tour_content($row);
    if(empty($content['index_en']))continue;
    $tourLocales=['en'];
    if(!empty($content['index_ru']))$tourLocales[]='ru';
    $pages[]=['key'=>'tour-'.(int)$row['id'],'path'=>'tour.php','id'=>(int)$row['id'],'label'=>'tour','locales'=>$tourLocales];
}
$urlFor=static function(array $page,string $locale)use($base):string{
    if($page['path']==='')return $base.'?lang='.$locale;
    $query=isset($page['id'])?'id='.(int)$page['id'].'&lang='.$locale:'lang='.$locale;
    return $base.$page['path'].'?'.$query;
};
$xml='<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml.='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach($pages as $page){
    $pageLocales=$page['locales']??$locales;
    foreach($pageLocales as $locale){
        $xml.="  <url>\n";
        $xml.='    <loc>'.htmlspecialchars($urlFor($page,$locale),ENT_XML1|ENT_COMPAT,'UTF-8')."</loc>\n";
        foreach($pageLocales as $alternate){
            $xml.='    <xhtml:link rel="alternate" hreflang="'.$alternate.'" href="'.htmlspecialchars($urlFor($page,$alternate),ENT_XML1|ENT_COMPAT,'UTF-8').'" />' . "\n";
        }
        $xml.='    <xhtml:link rel="alternate" hreflang="x-default" href="'.htmlspecialchars($urlFor($page,'en'),ENT_XML1|ENT_COMPAT,'UTF-8').'" />' . "\n";
        $xml.="  </url>\n";
    }
}
$xml.='</urlset>';
echo $xml;
