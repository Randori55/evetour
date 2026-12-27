<?php
$locale=strtolower((string)($_GET['lang']??'en'));
if(!in_array($locale,['en','ru'],true))$locale='en';
header('Location: /?lang='.rawurlencode($locale).'#tours',true,301);
exit;
