<?php /* favoris.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db=getDB(); $uid=(int)$_SESSION['user_id'];
$stmt=$db->prepare("SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.ville uvil FROM favoris f JOIN annonces a ON a.id=f.annonce_id JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id WHERE f.user_id=:u AND a.statut='publiee' ORDER BY f.cree_le DESC");
$stmt->execute([':u'=>$uid]); $favs=$stmt->fetchAll();
$favIds=array_column($favs,'id');
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token']?>">
<title>Mes favoris — <?= SITE_NAME ?></title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include '../includes/navbar.php'; ?>
<div class="page"><div class="wrap" style="padding:24px 20px 48px">
<div class="sec-head" style="margin-bottom:20px">
<h1 style="font-family:var(--fh);font-size:1.5rem">❤️ Mes favoris (<?= count($favs)?>)</h1>
</div>
<?php if(empty($favs)):?>
<div class="empty"><div class="empty-ico">🤍</div><h2>Aucun favori</h2><p>Ajoutez des annonces à vos favoris en cliquant sur le ❤️</p><a href="index.php" class="btn btn-prim">Parcourir les annonces</a></div>
<?php else:?>
<div class="ann-grid">
<?php foreach($favs as $a):?>
<div class="ann-card" onclick="location.href='detail.php?id=<?= $a['id']?>'">
<div class="ann-img">
<?php if($a['image_principale']):?><img src="../uploads/annonces/<?= clean($a['image_principale'])?>" alt=""><?php else:?><?= $a['cico']?><?php endif;?>
<div class="ann-badges"><span class="tag tag-cat"><?= $a['cico']?> <?= clean($a['cnom'])?></span></div>
<button class="fav-btn on" data-id="<?= $a['id']?>" data-root="../">❤️</button>
</div>
<div class="ann-body">
<div class="ann-cat"><?= clean($a['cnom'])?></div>
<div class="ann-title"><a href="detail.php?id=<?= $a['id']?>"><?= clean($a['titre'])?></a></div>
<div class="ann-price"><?= formatPrix($a['prix'],$a['prix_type'])?></div>
<div class="ann-foot"><span>📍 <?= clean($a['uvil']??'—')?></span><span><?= tempsRelatif($a['cree_le'])?></span></div>
</div>
</div>
<?php endforeach;?>
</div>
<?php endif;?>
</div></div>
<script src="../js/main.js"></script></body></html>
