<?php /* mes-annonces.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db=$getDB=getDB(); $uid=(int)$_SESSION['user_id'];

$filtre=clean($_GET['statut']??'tous');
$where="WHERE a.user_id=:u".($filtre!=='tous'?" AND a.statut='$filtre'":'')." AND a.statut!='supprimee'";
$stmt=$db->prepare("SELECT a.*,c.nom cnom,c.icone cico FROM annonces a JOIN categories c ON c.id=a.categorie_id $where ORDER BY a.cree_le DESC");
$stmt->execute([':u'=>$uid]); $anns=$stmt->fetchAll();

$counts=$db->prepare("SELECT statut,COUNT(*) n FROM annonces WHERE user_id=:u AND statut!='supprimee' GROUP BY statut");
$counts->execute([':u'=>$uid]); $counts=array_column($counts->fetchAll(),'n','statut');
$total=array_sum($counts);
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mes annonces — <?= SITE_NAME ?></title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>
<div class="page"><div class="wrap" style="padding:24px 20px 48px">
<div class="sec-head" style="margin-bottom:20px">
  <h1 style="font-family:var(--fh);font-size:1.5rem">📋 Mes annonces (<?= $total ?>)</h1>
  <a href="creer.php" class="btn btn-prim">+ Nouvelle annonce</a>
</div>

<!-- Filtres statut -->
<div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:18px">
  <?php
  $statuts=[''   =>'Toutes','publiee'=>'✅ Publiées','en_attente'=>'⏳ En attente','brouillon'=>'📝 Brouillons','refusee'=>'❌ Refusées'];
  foreach ($statuts as $sv=>$sl):
    $key=$sv?:('tous');
    $n=$sv?($counts[$sv]??0):$total;
  ?>
  <a href="?statut=<?= $sv?:'tous' ?>" class="cat-pill <?= $filtre===($sv?:$'tous')?'active':'' ?>" style="text-decoration:none">
    <?= $sl ?> <?php if($n): ?><span style="font-size:.65rem;background:var(--bdr);padding:1px 6px;border-radius:9px"><?= $n ?></span><?php endif; ?>
  </a>
  <?php endforeach; ?>
</div>

<?php if (empty($anns)): ?>
<div class="empty"><div class="empty-ico">📋</div><h2>Aucune annonce</h2>
<p>Vous n'avez pas encore publié d'annonce.</p>
<a href="creer.php" class="btn btn-prim">Publier ma première annonce</a></div>
<?php else: ?>
<div class="card ann-tbl-wrap">
<table class="ann-tbl">
  <thead><tr><th>Annonce</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Vues</th><th>Date</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($anns as $a): ?>
  <tr>
    <td><div class="tbl-title-wrap">
      <div class="tbl-thumb"><?php if($a['image_principale']): ?><img src="../uploads/annonces/<?= clean($a['image_principale']) ?>" alt=""><?php else: ?><?= $a['cico'] ?><?php endif; ?></div>
      <div class="tbl-title"><?= clean($a['titre']) ?></div>
    </div></td>
    <td><?= $a['cico'] ?> <?= clean($a['cnom']) ?></td>
    <td><?= formatPrix($a['prix'],$a['prix_type'],false) ?></td>
    <td><span class="tag tag-<?= $a['statut']==='publiee'?'publiee':($a['statut']==='en_attente'?'attente':($a['statut']==='refusee'?'refusee':'brouillon')) ?>"><?= ucfirst(str_replace('_',' ',$a['statut'])) ?></span></td>
    <td>👁 <?= $a['vues'] ?></td>
    <td><?= date('d/m/Y',strtotime($a['cree_le'])) ?></td>
    <td><div class="tbl-actions">
      <a href="detail.php?id=<?= $a['id'] ?>" class="btn btn-ghost btn-xs">👁</a>
      <a href="modifier.php?id=<?= $a['id'] ?>" class="btn btn-out btn-xs">✏️</a>
      <a href="supprimer.php?id=<?= $a['id'] ?>" class="btn btn-red btn-xs" data-confirm="Supprimer cette annonce ?">🗑</a>
    </div></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
</div></div>
<script src="../js/main.js"></script></body></html>
