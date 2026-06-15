<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db = getDB();

// Statistiques globales
$stats = $db->query("SELECT
  (SELECT COUNT(*) FROM utilisateurs WHERE statut=1)                AS nb_users,
  (SELECT COUNT(*) FROM annonces     WHERE statut='publiee')        AS nb_publiees,
  (SELECT COUNT(*) FROM annonces     WHERE statut='en_attente')     AS nb_attente,
  (SELECT COUNT(*) FROM annonces     WHERE statut NOT IN('supprimee')) AS nb_total,
  (SELECT COUNT(*) FROM messages)                                   AS nb_messages,
  (SELECT COUNT(*) FROM signalements WHERE traite=0)                AS nb_signalements,
  (SELECT COUNT(*) FROM utilisateurs WHERE cree_le >= DATE_SUB(NOW(),INTERVAL 7 DAY)) AS new_users,
  (SELECT COUNT(*) FROM annonces     WHERE cree_le >= DATE_SUB(NOW(),INTERVAL 7 DAY)) AS new_ann
")->fetch();

// Annonces en attente de validation
$attente = $db->query("SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.email uemail
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  WHERE a.statut='en_attente' ORDER BY a.cree_le ASC LIMIT 15")->fetchAll();

// Derniers utilisateurs
$derniers_users = $db->query("SELECT * FROM utilisateurs ORDER BY cree_le DESC LIMIT 8")->fetchAll();

// Signalements non traités
$signalements = $db->query("SELECT s.*,a.titre ann_titre,u.prenom,u.nom unom
  FROM signalements s LEFT JOIN annonces a ON a.id=s.annonce_id
  LEFT JOIN utilisateurs u ON u.id=s.user_id
  WHERE s.traite=0 ORDER BY s.cree_le DESC LIMIT 8")->fetchAll();

// Annonces récentes
$dernieres_ann = $db->query("SELECT a.*,c.icone cico,u.prenom,u.nom unom
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  WHERE a.statut!='supprimee' ORDER BY a.cree_le DESC LIMIT 8")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Administration — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>

<div class="adm-layout">

  <!-- Sidebar admin -->
  <aside class="adm-side">
    <div class="adm-logo">⚙️ <?= SITE_NAME ?> Admin</div>
    <nav class="adm-nav">
      <div class="adm-nav-sec">Tableau de bord</div>
      <a href="index.php" class="on">📊 Vue d'ensemble</a>

      <div class="adm-nav-sec">Contenu</div>
      <a href="annonces.php">📢 Annonces
        <?php if ($stats['nb_attente'] > 0): ?>
          <span class="nc"><?= $stats['nb_attente'] ?></span>
        <?php endif; ?>
      </a>
      <a href="categories.php">📂 Catégories</a>

      <div class="adm-nav-sec">Utilisateurs</div>
      <a href="utilisateurs.php">👥 Utilisateurs</a>
      <a href="messages.php">✉️ Messages</a>
      <a href="signalements.php">🚩 Signalements
        <?php if ($stats['nb_signalements'] > 0): ?>
          <span class="nc"><?= $stats['nb_signalements'] ?></span>
        <?php endif; ?>
      </a>

      <div class="adm-nav-sec">Paramètres</div>
      <a href="../index.php">🌐 Voir le site</a>
      <a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
    </nav>
  </aside>

  <!-- Main -->
  <div class="adm-main">
    <div class="adm-topbar">
      <div class="adm-topbar-title">📊 Tableau de bord</div>
      <div style="font-size:.8rem;color:var(--text3)">
        Bienvenue, <strong style="color:var(--gold2)"><?= clean($_SESSION['user_prenom']??'Admin') ?></strong>
        · <?= date('d/m/Y H:i') ?>
      </div>
    </div>

    <div class="adm-content">

      <!-- Stats -->
      <div class="adm-stats">
        <div class="astat">
          <div class="astat-lbl">Utilisateurs actifs</div>
          <div class="astat-val"><?= number_format($stats['nb_users'],0,',',' ') ?></div>
          <div class="astat-sub">+<?= $stats['new_users'] ?> cette semaine</div>
          <div class="astat-ico">👥</div>
        </div>
        <div class="astat">
          <div class="astat-lbl">Annonces publiées</div>
          <div class="astat-val"><?= number_format($stats['nb_publiees'],0,',',' ') ?></div>
          <div class="astat-sub">+<?= $stats['new_ann'] ?> cette semaine</div>
          <div class="astat-ico">📢</div>
        </div>
        <div class="astat" style="border-color:rgba(212,168,67,.35)">
          <div class="astat-lbl">En attente de validation</div>
          <div class="astat-val" style="color:var(--gold)"><?= $stats['nb_attente'] ?></div>
          <div class="astat-sub">À traiter maintenant</div>
          <div class="astat-ico">⏳</div>
        </div>
        <div class="astat" style="<?= $stats['nb_signalements']>0?'border-color:rgba(224,90,90,.35)':'' ?>">
          <div class="astat-lbl">Signalements</div>
          <div class="astat-val" style="<?= $stats['nb_signalements']>0?'color:var(--red)':'' ?>"><?= $stats['nb_signalements'] ?></div>
          <div class="astat-sub">Non traités</div>
          <div class="astat-ico">🚩</div>
        </div>
      </div>

      <!-- Annonces en attente -->
      <?php if (!empty($attente)): ?>
      <div class="adm-tbl-card" style="border-color:rgba(212,168,67,.3)">
        <div class="adm-tbl-head" style="background:rgba(212,168,67,.06)">
          <h2>⏳ Annonces en attente de validation (<?= count($attente) ?>)</h2>
          <a href="annonces.php?filtre=en_attente" class="btn btn-out btn-sm">Voir tout</a>
        </div>
        <table class="adm-table">
          <thead><tr><th>Annonce</th><th>Auteur</th><th>Catégorie</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($attente as $a): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <div class="tbl-thumb" style="width:38px;height:38px">
                  <?php if ($a['image_principale']): ?>
                    <img src="../uploads/annonces/<?= clean($a['image_principale']) ?>" alt="">
                  <?php else: ?><?= $a['cico'] ?><?php endif; ?>
                </div>
                <div style="font-size:.82rem;font-weight:600;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= clean($a['titre']) ?>
                </div>
              </div>
            </td>
            <td>
              <div style="font-size:.8rem"><?= clean($a['prenom'].' '.$a['unom']) ?></div>
              <div style="font-size:.7rem;color:var(--text3)"><?= clean($a['uemail']) ?></div>
            </td>
            <td><?= $a['cico'] ?> <?= clean($a['cnom']) ?></td>
            <td style="font-size:.75rem;color:var(--text3)"><?= tempsRelatif($a['cree_le']) ?></td>
            <td>
              <div style="display:flex;gap:5px">
                <a href="../annonces/detail.php?id=<?= $a['id'] ?>" target="_blank" class="btn btn-ghost btn-xs">👁</a>
                <a href="action-annonce.php?id=<?= $a['id'] ?>&action=publier&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-grn btn-xs">✅ Publier</a>
                <a href="action-annonce.php?id=<?= $a['id'] ?>&action=refuser&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-red btn-xs">❌ Refuser</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <!-- Grid 2 colonnes -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px">

        <!-- Derniers utilisateurs -->
        <div class="adm-tbl-card">
          <div class="adm-tbl-head">
            <h2>👥 Nouveaux utilisateurs</h2>
            <a href="utilisateurs.php" class="btn btn-ghost btn-xs">Voir tout →</a>
          </div>
          <table class="adm-table">
            <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Inscrit</th></tr></thead>
            <tbody>
            <?php foreach ($derniers_users as $u): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:8px">
                  <div class="tbl-thumb" style="width:30px;height:30px;border-radius:50%;font-size:.7rem">
                    <?= initiales($u['prenom'],$u['nom']) ?>
                  </div>
                  <div>
                    <div style="font-size:.82rem;font-weight:600"><?= clean($u['prenom'].' '.$u['nom']) ?></div>
                    <div style="font-size:.7rem;color:var(--text3)"><?= clean($u['email']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="tag <?= $u['role']==='admin'?'tag-admin':'tag-brouillon' ?>"><?= $u['role'] ?></span></td>
              <td style="font-size:.74rem;color:var(--text3)"><?= tempsRelatif($u['cree_le']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Signalements -->
        <div class="adm-tbl-card">
          <div class="adm-tbl-head">
            <h2>🚩 Signalements</h2>
            <a href="signalements.php" class="btn btn-ghost btn-xs">Voir tout →</a>
          </div>
          <?php if (empty($signalements)): ?>
            <div style="padding:24px;text-align:center;color:var(--text3);font-size:.84rem">
              ✅ Aucun signalement en attente
            </div>
          <?php else: ?>
          <table class="adm-table">
            <thead><tr><th>Annonce</th><th>Raison</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($signalements as $s): ?>
            <tr>
              <td style="font-size:.8rem;max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <?= clean($s['ann_titre']??'Annonce supprimée') ?>
              </td>
              <td style="font-size:.78rem"><?= clean($s['raison']) ?></td>
              <td style="font-size:.72rem;color:var(--text3)"><?= tempsRelatif($s['cree_le']) ?></td>
              <td>
                <a href="signalements.php?traiter=<?= $s['id'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-grn btn-xs">✓ Traité</a>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>

      </div>

      <!-- Toutes les annonces récentes -->
      <div class="adm-tbl-card">
        <div class="adm-tbl-head">
          <h2>📢 Annonces récentes</h2>
          <a href="annonces.php" class="btn btn-out btn-sm">Gérer tout →</a>
        </div>
        <table class="adm-table">
          <thead><tr><th>Annonce</th><th>Auteur</th><th>Prix</th><th>Statut</th><th>Vues</th><th>Date</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($dernieres_ann as $a): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:7px">
                <div class="tbl-thumb" style="width:34px;height:34px"><?= $a['cico'] ?></div>
                <div style="font-size:.8rem;font-weight:600;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= clean($a['titre']) ?>
                </div>
              </div>
            </td>
            <td style="font-size:.78rem"><?= clean($a['prenom'].' '.$a['unom']) ?></td>
            <td style="font-size:.78rem"><?= formatPrix($a['prix'],$a['prix_type'],false) ?></td>
            <td>
              <span class="tag tag-<?= $a['statut']==='publiee'?'publiee':($a['statut']==='en_attente'?'attente':($a['statut']==='refusee'?'refusee':'brouillon')) ?>">
                <?= ucfirst(str_replace('_',' ',$a['statut'])) ?>
              </span>
            </td>
            <td style="font-size:.78rem">👁 <?= $a['vues'] ?></td>
            <td style="font-size:.72rem;color:var(--text3)"><?= tempsRelatif($a['cree_le']) ?></td>
            <td>
              <div style="display:flex;gap:4px">
                <a href="../annonces/detail.php?id=<?= $a['id'] ?>" target="_blank" class="btn btn-ghost btn-xs">👁</a>
                <a href="action-annonce.php?id=<?= $a['id'] ?>&action=supprimer&csrf=<?= $_SESSION['csrf_token'] ?>"
                   class="btn btn-red btn-xs" onclick="return confirm('Supprimer ?')">🗑</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
