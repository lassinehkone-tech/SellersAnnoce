<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db=getDB();
if(isset($_GET['traiter'])&&verifierCSRF($_GET['csrf']??'')){
  $db->prepare("UPDATE signalements SET traite=1 WHERE id=:id")->execute([':id'=>(int)$_GET['traiter']]);
  redirect('signalements.php');
}
$filtre=clean($_GET['filtre']??'0');
$where=$filtre==='tous'?'1=1':"traite=$filtre";
$sigs=$db->query("SELECT s.*,a.titre ann_titre,a.id ann_id,u.prenom,u.nom unom FROM signalements s LEFT JOIN annonces a ON a.id=s.annonce_id LEFT JOIN utilisateurs u ON u.id=s.user_id WHERE $where ORDER BY s.cree_le DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Signalements — <?= SITE_NAME ?> Admin</title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div>
<div class="adm-layout">
<aside class="adm-side">
<div class="adm-logo">⚙️ <?= SITE_NAME ?> Admin</div>
<nav class="adm-nav">
<div class="adm-nav-sec">Tableau de bord</div><a href="index.php">📊 Vue d'ensemble</a>
<div class="adm-nav-sec">Contenu</div><a href="annonces.php">📢 Annonces</a><a href="categories.php">📂 Catégories</a>
<div class="adm-nav-sec">Utilisateurs</div><a href="utilisateurs.php">👥 Utilisateurs</a><a href="messages.php">✉️ Messages</a>
<a href="signalements.php" class="on">🚩 Signalements</a>
<div class="adm-nav-sec">Paramètres</div><a href="../index.php">🌐 Voir le site</a><a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
</nav></aside>
<div class="adm-main">
<div class="adm-topbar"><div class="adm-topbar-title">🚩 Signalements</div></div>
<div class="adm-content">
<div style="display:flex;gap:7px;margin-bottom:16px">
<a href="?filtre=0" class="cat-pill <?= $filtre==='0'?'active':'' ?>" style="text-decoration:none">⏳ En attente</a>
<a href="?filtre=1" class="cat-pill <?= $filtre==='1'?'active':'' ?>" style="text-decoration:none">✅ Traités</a>
<a href="?filtre=tous" class="cat-pill <?= $filtre==='tous'?'active':'' ?>" style="text-decoration:none">Tous</a>
</div>
<div class="adm-tbl-card">
<div class="adm-tbl-head"><h2>Signalements (<?= count($sigs)?>)</h2></div>
<?php if(empty($sigs)):?>
<div style="padding:28px;text-align:center;color:var(--text3)">✅ Aucun signalement<?= $filtre==='0'?' en attente':'' ?>.</div>
<?php else:?>
<table class="adm-table">
<thead><tr><th>Annonce</th><th>Signalé par</th><th>Raison</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($sigs as $s):?>
<tr>
<td><a href="../annonces/detail.php?id=<?= $s['ann_id']?>" target="_blank" style="color:var(--gold);font-size:.82rem"><?= clean($s['ann_titre']??'Annonce supprimée')?></a></td>
<td style="font-size:.8rem"><?= $s['prenom']?clean($s['prenom'].' '.$s['unom']):'Anonyme'?></td>
<td style="font-size:.8rem"><?= clean($s['raison'])?></td>
<td style="font-size:.72rem;color:var(--text3)"><?= tempsRelatif($s['cree_le'])?></td>
<td><span class="tag <?= $s['traite']?'tag-publiee':'tag-attente'?>"><?= $s['traite']?'Traité':'En attente'?></span></td>
<td>
<div style="display:flex;gap:5px">
<?php if($s['ann_id']):?>
<a href="annonces.php?id=<?= $s['ann_id']?>&action=supprimer&csrf=<?= $_SESSION['csrf_token']?>" class="btn btn-red btn-xs" onclick="return confirm('Supprimer l\'annonce ?')">🗑 Annonce</a>
<?php endif;?>
<?php if(!$s['traite']):?>
<a href="?traiter=<?= $s['id']?>&csrf=<?= $_SESSION['csrf_token']?>" class="btn btn-grn btn-xs">✓ Traité</a>
<?php endif;?>
</div>
</td>
</tr>
<?php endforeach;?>
</tbody></table>
<?php endif;?>
</div>
</div></div></div>
<script src="../js/main.js"></script></body></html>
