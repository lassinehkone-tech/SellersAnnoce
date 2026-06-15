<?php /* toggle-fav.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
header('Content-Type: application/json');
if(!estConnecte()){echo json_encode(['ok'=>false]);exit;}
if(!verifierCSRF($_POST['csrf_token']??'')){echo json_encode(['ok'=>false]);exit;}
$db=getDB(); $uid=(int)$_SESSION['user_id']; $annId=(int)($_POST['annonce_id']??0);
if(!$annId){echo json_encode(['ok'=>false]);exit;}
$chk=$db->prepare("SELECT id FROM favoris WHERE user_id=:u AND annonce_id=:a");
$chk->execute([':u'=>$uid,':a'=>$annId]); $exists=$chk->fetch();
if($exists){$db->prepare("DELETE FROM favoris WHERE user_id=:u AND annonce_id=:a")->execute([':u'=>$uid,':a'=>$annId]);$fav=false;}
else{$db->prepare("INSERT IGNORE INTO favoris(user_id,annonce_id) VALUES(:u,:a)")->execute([':u'=>$uid,':a'=>$annId]);$fav=true;}
echo json_encode(['ok'=>true,'fav'=>$fav]);
