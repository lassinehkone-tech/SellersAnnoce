<?php /* profil.php */
define('ROOT','');
require_once __DIR__.'/includes/config.php';
$db=getDB();
$id=(int)($_GET['id']??0); if(!$id)redirect('index.php');
$user=$db->prepare("SELECT id,nom,prenom,avatar,bio,ville,pays,cree_le,role FROM utilisateurs WHERE id=:id AND statut=1");
$user->execute([':id'=>$id]); $user=$user->fetch(); if(!$user)redirect('index.php');
$anns=$db->prepare("SELECT a.*,c.nom cnom,c.icone cico FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.user_id=:u AND a.statut='publiee' ORDER BY a.cree_le DESC");
$anns->execute([':u'=>$id]); $anns=$anns->fetchAll();
$vues=$db->prepare("SELECT COALESCE(SUM(vues),0) FROM annonces WHERE user_id=:u AND statut='publiee'"); $vues->execute([':u'=>$id]); $vues=(int)$vues->fetchColumn();
$ini=initiales($user['prenom'],$user['nom']); $avUrl=avatarUrl($user['avatar']);
$isMe=estConnecte()&&$_SESSION['user_id']==$id;
$myUid=(int)($_SESSION['user_id']??0);
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token']?>">
<title><?= clean($user['prenom'].' '.$user['nom'])?> — <?= SITE_NAME?></title>
<link rel="stylesheet" href="css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include 'includes/navbar.php';?>
<div class="page"><div class="wrap" style="padding:24px 20px 48px">
<div class="card" style="margin-bottom:24px;overflow:hidden">
  <div class="prof-banner" style="height:160px"><div style="position:absolute;inset:0;background:linear-gradient(135deg,rgba(212,168,67,.18),rgba(30,30,90,.25))"></div><div class="prof-banner-ov"></div></div>
  <div class="prof-info">
    <div class="prof-av-wrap"><div class="prof-av"><?php if($avUrl):?><img src="<?= $avUrl?>" alt=""><?php else:?><?= $ini?><?php endif;?></div></div>
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px">
      <div>
        <div class="prof-name"><?= clean($user['prenom'].' '.$user['nom'])?></div>
        <div class="prof-meta">
          <?php if($user['ville']):?><span>📍 <?= clean($user['ville'])?></span><?php endif;?>
          <span>🗓 Membre depuis <?= date('Y',strtotime($user['cree_le']))?></span>
          <?php if($user['role']!=='user'):?><span class="tag tag-admin"><?= ucfirst($user['role'])?></span><?php endif;?>
        </div>
        <?php if($user['bio']):?><div class="prof-bio"><?= clean($user['bio'])?></div><?php endif;?>
        <div class="prof-stats">
          <div><div class="ps-v"><?= count($anns)?></div><div class="ps-l">Annonces</div></div>
          <div><div class="ps-v"><?= $vues?></div><div class="ps-l">Vues</div></div>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <?php if($isMe):?>
          <a href="mon-compte.php" class="btn btn-prim btn-sm">✏️ Modifier mon profil</a>
        <?php elseif(estConnecte()):?>
          <?php $cv=convId(0,$myUid,$id);?>
          <a href="messages/index.php?dest=<?= $id?>&ann=0" class="btn btn-prim btn-sm">💬 Contacter</a>
        <?php else:?>
          <a href="connexion.php" class="btn btn-prim btn-sm">💬 Contacter</a>
        <?php endif;?>
      </div>
    </div>
  </div>
</div>
<div class="sec-head" style="margin-bottom:16px"><h2 class="sec-title">Annonces de <?= clean($user['prenom'])?> (<?= count($anns)?>)</h2></div>
<?php if(empty($anns)):?>
<div class="empty"><div class="empty-ico">📢</div><h2>Aucune annonce</h2><p>Cet utilisateur n'a pas encore publié d'annonce.</p></div>
<?php else:?>
<div class="ann-grid">
<?php foreach($anns as $a):?>
<div class="ann-card" onclick="location.href='annonces/detail.php?id=<?= $a['id']?>'">
<div class="ann-img"><?php if($a['image_principale']):?><img src="uploads/annonces/<?= clean($a['image_principale'])?>" alt=""><?php else:?><?= $a['cico']?><?php endif;?><div class="ann-badges"><span class="tag tag-cat"><?= $a['cico']?></span></div></div>
<div class="ann-body"><div class="ann-cat"><?= clean($a['cnom'])?></div><div class="ann-title"><a href="annonces/detail.php?id=<?= $a['id']?>"><?= clean($a['titre'])?></a></div><div class="ann-price"><?= formatPrix($a['prix'],$a['prix_type'])?></div><div class="ann-foot"><span>📍 <?= clean($a['localisation']??'—')?></span><span>👁 <?= $a['vues']?></span></div></div>
</div>
<?php endforeach;?>
</div>
<?php endif;?>
</div></div>
<script src="js/main.js"></script></body></html>
