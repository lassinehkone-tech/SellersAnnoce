<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db=getDB();
$convs=$db->query("SELECT m.conversation_id,COUNT(*) nb_msg,MAX(m.cree_le) last_msg,
  SUM(CASE WHEN m.lu=0 THEN 1 ELSE 0 END) nb_nolus,
  m2.contenu last_contenu,
  a.id ann_id, a.titre ann_titre,
  u1.prenom p1, u1.nom n1, u1.email e1,
  u2.prenom p2, u2.nom n2, u2.email e2
  FROM messages m
  JOIN messages m2 ON m2.id=(SELECT MAX(id) FROM messages WHERE conversation_id=m.conversation_id)
  LEFT JOIN annonces a ON a.id=m.annonce_id
  JOIN utilisateurs u1 ON u1.id=m.expediteur
  JOIN utilisateurs u2 ON u2.id=m.destinataire
  GROUP BY m.conversation_id, a.id, a.titre, m2.contenu, u1.id, u1.prenom, u1.nom, u1.email, u2.id, u2.prenom, u2.nom, u2.email
  ORDER BY last_msg DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Messages — <?= SITE_NAME ?> Admin</title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div>
<div class="adm-layout">
<aside class="adm-side">
<div class="adm-logo">⚙️ <?= SITE_NAME ?> Admin</div>
<nav class="adm-nav">
<div class="adm-nav-sec">Tableau de bord</div><a href="index.php">📊 Vue d'ensemble</a>
<div class="adm-nav-sec">Contenu</div><a href="annonces.php">📢 Annonces</a><a href="categories.php">📂 Catégories</a>
<div class="adm-nav-sec">Utilisateurs</div><a href="utilisateurs.php">👥 Utilisateurs</a><a href="messages.php" class="on">✉️ Messages</a><a href="signalements.php">🚩 Signalements</a>
<div class="adm-nav-sec">Paramètres</div><a href="../index.php">🌐 Voir le site</a><a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
</nav></aside>
<div class="adm-main">
<div class="adm-topbar"><div class="adm-topbar-title">✉️ Conversations (<?= count($convs)?>)</div></div>
<div class="adm-content">
<div class="adm-tbl-card">
<div class="adm-tbl-head"><h2>Toutes les conversations</h2></div>
<table class="adm-table">
<thead><tr><th>Expéditeur</th><th>Destinataire</th><th>Annonce</th><th>Messages</th><th>Non lus</th><th>Dernier message</th><th>Date</th></tr></thead>
<tbody>
<?php foreach($convs as $c):?>
<tr>
<td style="font-size:.8rem"><strong><?= clean($c['p1'].' '.$c['n1'])?></strong><br><span style="color:var(--text3);font-size:.7rem"><?= clean($c['e1'])?></span></td>
<td style="font-size:.8rem"><strong><?= clean($c['p2'].' '.$c['n2'])?></strong><br><span style="color:var(--text3);font-size:.7rem"><?= clean($c['e2'])?></span></td>
<td style="font-size:.78rem"><?php if($c['ann_id']):?><a href="../annonces/detail.php?id=<?= $c['ann_id']?>" target="_blank" style="color:var(--gold)"><?= clean(mb_substr($c['ann_titre'],0,30))?></a><?php else:?>—<?php endif;?></td>
<td style="font-size:.8rem;text-align:center"><?= $c['nb_msg']?></td>
<td style="text-align:center"><?php if($c['nb_nolus']>0):?><span class="badge-dot" style="position:static;display:inline-flex"><?= $c['nb_nolus']?></span><?php else:?>—<?php endif;?></td>
<td style="font-size:.76rem;color:var(--text2);max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= clean(mb_substr($c['last_contenu'],0,60))?></td>
<td style="font-size:.72rem;color:var(--text3)"><?= tempsRelatif($c['last_msg'])?></td>
</tr>
<?php endforeach;?>
</tbody></table>
</div>
</div></div></div>
<script src="../js/main.js"></script></body></html>
