<?php /* supprimer.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db=getDB(); $uid=(int)$_SESSION['user_id'];
$id=(int)($_GET['id']??0);
$a=$db->prepare("SELECT * FROM annonces WHERE id=:id AND user_id=:u");
$a->execute([':id'=>$id,':u'=>$uid]); $a=$a->fetch();
if(!$a) redirect('mes-annonces.php');
if($_SERVER['REQUEST_METHOD']==='POST'&&verifierCSRF($_POST['csrf_token']??'')){
  $db->prepare("UPDATE annonces SET statut='supprimee' WHERE id=:id AND user_id=:u")->execute([':id'=>$id,':u'=>$uid]);
  redirect('mes-annonces.php?deleted=1');
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Supprimer l'annonce — <?= SITE_NAME ?></title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include '../includes/navbar.php'; ?>
<div class="page"><div class="wrap-xs" style="padding:48px 20px">
<div class="card" style="border-color:rgba(224,90,90,.3)">
<div style="padding:28px;text-align:center">
<div style="font-size:3rem;margin-bottom:14px">🗑️</div>
<h2 style="font-family:var(--fh);font-size:1.3rem;margin-bottom:8px">Supprimer cette annonce ?</h2>
<p style="color:var(--text3);font-size:.88rem;margin-bottom:4px">« <?= clean($a['titre']) ?> »</p>
<p style="color:var(--text3);font-size:.82rem;margin-bottom:24px">Cette action est irréversible.</p>
<form method="POST" style="display:flex;gap:10px;justify-content:center">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<button type="submit" class="btn btn-red">🗑 Supprimer définitivement</button>
<a href="detail.php?id=<?= $id?>" class="btn btn-out">Annuler</a>
</form></div></div>
</div></div>
<script src="../js/main.js"></script></body></html>
