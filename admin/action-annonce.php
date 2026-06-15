<?php /* admin/action-annonce.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$id=(int)($_GET['id']??0); $action=clean($_GET['action']??'');
if($id && $action && verifierCSRF($_GET['csrf']??'')){
  $db=getDB();
  switch($action){
    case 'publier':
      $db->prepare("UPDATE annonces SET statut='publiee' WHERE id=:id")->execute([':id'=>$id]);
      $sa=$db->prepare("SELECT user_id,titre FROM annonces WHERE id=:id"); $sa->execute([':id'=>$id]); $a=$sa->fetch();
      if($a) notifier($a['user_id'],'annonce_publiee','✅ Annonce publiée !','« '.$a['titre'].' » est maintenant visible.','../annonces/detail.php?id='.$id);
      break;
    case 'refuser':
      $db->prepare("UPDATE annonces SET statut='refusee' WHERE id=:id")->execute([':id'=>$id]);
      $sa=$db->prepare("SELECT user_id,titre FROM annonces WHERE id=:id"); $sa->execute([':id'=>$id]); $a=$sa->fetch();
      if($a) notifier($a['user_id'],'annonce_refusee','❌ Annonce refusée','« '.$a['titre'].' » n\'a pas été acceptée.','');
      break;
    case 'supprimer':
      $db->prepare("UPDATE annonces SET statut='supprimee' WHERE id=:id")->execute([':id'=>$id]); break;
  }
}
$back=$_SERVER['HTTP_REFERER']??'index.php';
header('Location: '.$back); exit;
