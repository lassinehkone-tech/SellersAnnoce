<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db = getDB();

// Actions
if (isset($_GET['action']) && isset($_GET['id']) && verifierCSRF($_GET['csrf']??'')) {
  $id = (int)$_GET['id'];
  if ($id === (int)$_SESSION['user_id']) { redirect('utilisateurs.php?err=self'); }
  switch (clean($_GET['action'])) {
    case 'bannir':
      $db->prepare("UPDATE utilisateurs SET statut=0 WHERE id=:id")->execute([':id'=>$id]); break;
    case 'activer':
      $db->prepare("UPDATE utilisateurs SET statut=1 WHERE id=:id")->execute([':id'=>$id]); break;
    case 'admin':
      $db->prepare("UPDATE utilisateurs SET role='admin' WHERE id=:id")->execute([':id'=>$id]); break;
    case 'user':
      $db->prepare("UPDATE utilisateurs SET role='user' WHERE id=:id")->execute([':id'=>$id]); break;
    case 'supprimer':
      $db->prepare("DELETE FROM utilisateurs WHERE id=:id")->execute([':id'=>$id]); break;
  }
  redirect('utilisateurs.php');
}

$q    = clean($_GET['q']    ?? '');
$role = clean($_GET['role'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$per  = 20;

$where  = ['1=1'];
$params = [];
if ($q)    { $where[] = "(u.nom LIKE :q OR u.prenom LIKE :q2 OR u.email LIKE :q3)"; $params[':q']="%$q%";$params[':q2']="%$q%";$params[':q3']="%$q%"; }
if ($role) { $where[] = "u.role=:r"; $params[':r']=$role; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$stC=$db->prepare("SELECT COUNT(*) FROM utilisateurs u $wSQL"); $stC->execute($params); $total=(int)$stC->fetchColumn();
$pages=max(1,ceil($total/$per));

$sql="SELECT u.*,(SELECT COUNT(*) FROM annonces WHERE user_id=u.id AND statut!='supprimee') nb_ann FROM utilisateurs u $wSQL ORDER BY u.cree_le DESC LIMIT :lim OFFSET :off";
$st=$db->prepare($sql);
foreach($params as $k=>$v) $st->bindValue($k,$v);
$st->bindValue(':lim',$per,PDO::PARAM_INT);
$st->bindValue(':off',($page-1)*$per,PDO::PARAM_INT);
$st->execute(); $users=$st->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Utilisateurs — <?= SITE_NAME ?> Admin</title>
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
      <a href="annonces.php">📢 Annonces</a>
      <a href="categories.php">📂 Catégories</a>
      <div class="adm-nav-sec">Utilisateurs</div>
      <a href="utilisateurs.php" class="on">👥 Utilisateurs</a>
      <a href="messages.php">✉️ Messages</a>
      <a href="signalements.php">🚩 Signalements</a>
      <div class="adm-nav-sec">Paramètres</div>
      <a href="../index.php">🌐 Voir le site</a>
      <a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
    </nav>
  </aside>
  <div class="adm-main">
    <div class="adm-topbar">
      <div class="adm-topbar-title">👥 Gestion des utilisateurs</div>
      <div style="font-size:.78rem;color:var(--text3)"><?= $total ?> utilisateur<?= $total!=1?'s':'' ?></div>
    </div>
    <div class="adm-content">

      <!-- Filtres rôle -->
      <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:16px">
        <?php foreach ([''=> 'Tous','user'=>'👤 Membres','moderateur'=>'🛡 Modérateurs','admin'=>'⭐ Admins'] as $rv=>$rl): ?>
          <a href="?role=<?= $rv ?>" class="cat-pill <?= $role===$rv?'active':'' ?>" style="text-decoration:none"><?= $rl ?></a>
        <?php endforeach; ?>
      </div>

      <div class="adm-tbl-card">
        <div class="adm-tbl-head">
          <h2>Utilisateurs (<?= $total ?>)</h2>
          <form method="GET" class="sbar">
            <input type="hidden" name="role" value="<?= $role ?>">
            <input type="text" name="q" value="<?= $q ?>" placeholder="Nom, email…">
            <button type="submit" class="btn btn-prim btn-sm">Chercher</button>
            <?php if ($q): ?><a href="?role=<?= $role ?>" class="btn btn-ghost btn-sm">✕</a><?php endif; ?>
          </form>
        </div>
        <table class="adm-table">
          <thead><tr><th>Utilisateur</th><th>Sexe/Genre</th><th>Ville</th><th>Rôle</th><th>Statut</th><th>Annonces</th><th>Inscrit</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:9px">
                <div class="tbl-thumb" style="width:34px;height:34px;border-radius:50%;font-size:.72rem">
                  <?php $av=avatarUrl($u['avatar']); if($av):?><img src="<?= $av ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%"><?php else:?><?= initiales($u['prenom'],$u['nom'])?><?php endif;?>
                </div>
                <div>
                  <div style="font-size:.82rem;font-weight:600"><?= clean($u['prenom'].' '.$u['nom']) ?></div>
                  <div style="font-size:.7rem;color:var(--text3)"><?= clean($u['email']) ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:.78rem"><?= ucfirst($u['sexe']) ?><?= $u['genre']?' / '.clean($u['genre']):'' ?></td>
            <td style="font-size:.78rem"><?= clean($u['ville']??'—') ?></td>
            <td>
              <span class="tag <?= $u['role']==='admin'?'tag-admin':($u['role']==='moderateur'?'tag-attente':'tag-brouillon') ?>">
                <?= ucfirst($u['role']) ?>
              </span>
            </td>
            <td>
              <span class="tag <?= $u['statut']?'tag-publiee':'tag-refusee' ?>">
                <?= $u['statut'] ? 'Actif' : 'Banni' ?>
              </span>
            </td>
            <td style="font-size:.78rem">📢 <?= $u['nb_ann'] ?></td>
            <td style="font-size:.72rem;color:var(--text3)"><?= date('d/m/Y',strtotime($u['cree_le'])) ?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap">
                <a href="../profil.php?id=<?= $u['id'] ?>" target="_blank" class="btn btn-ghost btn-xs">👁</a>
                <?php if ($u['statut']): ?>
                  <a href="?id=<?= $u['id'] ?>&action=bannir&csrf=<?= $_SESSION['csrf_token'] ?>"
                     class="btn btn-red btn-xs" onclick="return confirm('Bannir cet utilisateur ?')">🚫</a>
                <?php else: ?>
                  <a href="?id=<?= $u['id'] ?>&action=activer&csrf=<?= $_SESSION['csrf_token'] ?>"
                     class="btn btn-grn btn-xs">✅ Activer</a>
                <?php endif; ?>
                <?php if ($u['role']!=='admin'): ?>
                  <a href="?id=<?= $u['id'] ?>&action=admin&csrf=<?= $_SESSION['csrf_token'] ?>"
                     class="btn btn-out btn-xs">⭐ Admin</a>
                <?php else: ?>
                  <a href="?id=<?= $u['id'] ?>&action=user&csrf=<?= $_SESSION['csrf_token'] ?>"
                     class="btn btn-ghost btn-xs">👤 User</a>
                <?php endif; ?>
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <a href="?id=<?= $u['id'] ?>&action=supprimer&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-red btn-xs" onclick="return confirm('Supprimer définitivement ?')">🗑</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php if ($pages > 1): ?>
        <div class="pages">
          <?php for ($i=1;$i<=$pages;$i++): ?>
            <a href="?q=<?= $q ?>&role=<?= $role ?>&page=<?= $i ?>" class="pg <?= $i===$page?'on':'' ?>"><?= $i ?></a>
          <?php endfor; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="../js/main.js"></script>
</body>
</html>
