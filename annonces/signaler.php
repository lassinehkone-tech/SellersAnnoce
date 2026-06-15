<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
header('Content-Type: application/json');
if(!verifierCSRF($_POST['csrf_token']??'')){echo json_encode(['ok'=>false]);exit;}
$db=getDB();
$annId=(int)($_POST['annonce_id']??0);
$raison=clean($_POST['raison']??'');
if(!$annId||!$raison){echo json_encode(['ok'=>false]);exit;}
$uid=estConnecte()?(int)$_SESSION['user_id']:null;
$db->prepare("INSERT INTO signalements(annonce_id,user_id,raison) VALUES(:a,:u,:r)")
   ->execute([':a'=>$annId,':u'=>$uid,':r'=>mb_substr($raison,0,120)]);
echo json_encode(['ok'=>true]);
