<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db = getDB();

// Actions rapides
if (isset($_GET['action']) && isset($_GET['id']) && verifierCSRF($_GET['csrf']??'')) {
  $id = (int)$_GET['id'];
  $action = clean($_GET['action']);
  switch ($action) {
    case 'publier':
      $db->prepare("UPDATE annonces SET statut='publiee' WHERE id=:id")->execute([':id'=>$id]);
      // Notifier l'auteur
      $a = $db->prepare("SELECT user_id,titre FROM annonces WHERE id=:id")->execute([':id'=>$id]) ? null : null;
      $sa = $db->prepare("SELECT user_id,titre FROM annonces WHERE id=:id"); $sa->execute([':id'=>$id]); $a=$sa->fetch();
      if ($a) notifier($a['user_id'],'annonce_publiee','Votre annonce est publiée !','« '.$a['titre'].' » est maintenant visible.','../annonces/detail.php?id='.$id);
      break;
    case 'refuser':
      $db->prepare("UPDATE annonces SET statut='refusee' WHERE id=:id")->execute([':id'=>$id]);
      $sa = $db->prepare("SELECT user_id,titre FROM annonces WHERE id=:id"); $sa->execute([':id'=>$id]); $a=$sa->fetch();
      if ($a) notifier($a['user_id'],'annonce_refusee','Annonce refusée','« '.$a['titre'].' » n\'a pas été acceptée.','');
      break;
    case 'supprimer':
      $db->prepare("UPDATE annonces SET statut='supprimee' WHERE id=:id")->execute([':id'=>$id]);
      break;
  }
  redirect('annonces.php?filtre='.($_GET['filtre']??''));
}

$filtre = clean($_GET['filtre'] ?? '');
$q      = clean($_GET['q']     ?? '');
$page   = max(1,(int)($_GET['page']??1));
$per    = 20;

$where  = ["a.statut != 'supprimee'"];
$params = [];
if ($filtre && $filtre !== 'tous') { $where[] = "a.statut=:f"; $params[':f'] = $filtre; }
if ($q) { $where[] = "(a.titre LIKE :q OR u.email LIKE :q2)"; $params[':q']="%$q%"; $params[':q2']="%$q%"; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$stC = $db->prepare("SELECT COUNT(*) FROM annonces a JOIN utilisateurs u ON u.id=a.user_id $wSQL");
$stC->execute($params); $total=(int)$stC->fetchColumn();
$pages = max(1,ceil($total/$per));

$sql = "SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.email uemail
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  $wSQL ORDER BY a.cree_le DESC LIMIT :lim OFFSET :off";
$st = $db->prepare($sql);
foreach ($params as $k=>$v) $st->bindValue($k,$v);
$st->bindValue(':lim',$per,PDO::PARAM_INT);
$st->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);
$st->execute(); $anns = $st->fetchAll();

$counts = $db->query("SELECT statut,COUNT(*) n FROM annonces WHERE statut!='supprimee' GROUP BY statut")->fetchAll();
$counts = array_column($counts,'n','statut');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Gestion annonces — <?= SITE_NAME ?> Admin</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<div class="adm-layout">
  <aside class="adm-side">
    <div class="adm-logo">⚙️ <?= SITE_NAME ?> Admin</div>
    <nav class="adm-nav">
      <div class="adm-nav-sec">Tableau de bord</div>
      <a href="index.php">📊 Vue d'ensemble</a>
      <div class="adm-nav-sec">Contenu</div>
      <a href="annonces.php" class="on">📢 Annonces<?php if($counts['en_attente']??0):?><span class="nc"><?= $counts['en_attente'] ?></span><?php endif;?></a>
      <a href="categories.php">📂 Catégories</a>
      <div class="adm-nav-sec">Utilisateurs</div>
      <a href="utilisateurs.php">👥 Utilisateurs</a>
      <a href="messages.php">✉️ Messages</a>
      <a href="signalements.php">🚩 Signalements</a>
      <div class="adm-nav-sec">Paramètres</div>
      <a href="../index.php">🌐 Voir le site</a>
      <a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
    </nav>
  </aside>
  <div class="adm-main">
    <div class="adm-topbar">
      <div class="adm-topbar-title">📢 Gestion des annonces</div>
      <div style="font-size:.78rem;color:var(--text3)"><?= $total ?> annonce<?= $total!=1?'s':'' ?> trouvée<?= $total!=1?'s':'' ?></div>
    </div>
    <div class="adm-content">

      <!-- Filtres statut -->
      <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:16px">
        <?php
        $statuts=[''=>'Toutes','en_attente'=>'⏳ En attente','publiee'=>'✅ Publiées','brouillon'=>'📝 Brouillons','refusee'=>'❌ Refusées'];
        foreach ($statuts as $sv=>$sl):
          $n = $sv ? ($counts[$sv]??0) : array_sum($counts);
        ?>
          <a href="?filtre=<?= $sv ?>" class="cat-pill <?= $filtre===$sv?'active':'' ?>" style="text-decoration:none">
            <?= $sl ?> <span style="font-size:.65rem;background:var(--bdr);padding:1px 5px;border-radius:8px"><?= $n ?></span>
          </a>
        <?php endforeach; ?>
      </div>

      <!-- Recherche -->
      <div class="adm-tbl-card">
        <div class="adm-tbl-head">
          <h2>Annonces (<?= $total ?>)</h2>
          <form method="GET" action="annonces.php" class="sbar">
            <input type="hidden" name="filtre" value="<?= $filtre ?>">
            <input type="text" name="q" value="<?= $q ?>" placeholder="Titre, email…">
            <button type="submit" class="btn btn-prim btn-sm">Chercher</button>
            <?php if ($q): ?><a href="annonces.php?filtre=<?= $filtre ?>" class="btn btn-ghost btn-sm">✕</a><?php endif; ?>
          </form>
        </div>

        <?php if (empty($anns)): ?>
          <div style="padding:32px;text-align:center;color:var(--text3)">Aucune annonce trouvée.</div>
        <?php else: ?>
        <table class="adm-table">
          <thead><tr><th>Annonce</th><th>Auteur</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Vues</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($anns as $a): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div class="tbl-thumb" style="width:38px;height:38px">
                  <?php if ($a['image_principale']): ?><img src="../uploads/annonces/<?= clean($a['image_principale']) ?>" alt=""><?php else: ?><?= $a['cico'] ?><?php endif; ?>
                </div>
                <div style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82rem;font-weight:600"><?= clean($a['titre']) ?></div>
              </div>
            </td>
            <td>
              <div style="font-size:.8rem"><?= clean($a['prenom'].' '.$a['unom']) ?></div>
              <div style="font-size:.7rem;color:var(--text3)"><?= clean($a['uemail']) ?></div>
            </td>
            <td><?= $a['cico'] ?> <?= clean($a['cnom']) ?></td>
            <td style="font-size:.78rem"><?= formatPrix($a['prix'],$a['prix_type'],false) ?></td>
            <td>
              <span class="tag tag-<?= $a['statut']==='publiee'?'publiee':($a['statut']==='en_attente'?'attente':($a['statut']==='refusee'?'refusee':'brouillon')) ?>">
                <?= ucfirst(str_replace('_',' ',$a['statut'])) ?>
              </span>
            </td>
            <td style="font-size:.78rem">👁 <?= $a['vues'] ?></td>
            <td style="font-size:.72rem;color:var(--text3)"><?= date('d/m/Y',strtotime($a['cree_le'])) ?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap">
                <a href="../annonces/detail.php?id=<?= $a['id'] ?>" target="_blank" class="btn btn-ghost btn-xs">👁</a>
                <?php if ($a['statut']==='en_attente'): ?>
                  <a href="?id=<?= $a['id'] ?>&action=publier&filtre=<?= $filtre ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="btn btn-grn btn-xs">✅</a>
                  <a href="?id=<?= $a['id'] ?>&action=refuser&filtre=<?= $filtre ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="btn btn-red btn-xs">❌</a>
                <?php elseif ($a['statut']==='refusee'): ?>
                  <a href="?id=<?= $a['id'] ?>&action=publier&filtre=<?= $filtre ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="btn btn-grn btn-xs">✅ Publier</a>
                <?php elseif ($a['statut']==='publiee'): ?>
                  <a href="?id=<?= $a['id'] ?>&action=refuser&filtre=<?= $filtre ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="btn btn-red btn-xs">❌ Dépublier</a>
                <?php endif; ?>
                <a href="?id=<?= $a['id'] ?>&action=supprimer&filtre=<?= $filtre ?>&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-red btn-xs" onclick="return confirm('Supprimer définitivement ?')">🗑</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <div class="pages">
          <?php for ($i=1;$i<=$pages;$i++): ?>
            <a href="?filtre=<?= $filtre ?>&q=<?= $q ?>&page=<?= $i ?>" class="pg <?= $i===$page?'on':'' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="../js/main.js"></script>
</body>
</html>
