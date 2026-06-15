<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db  = getDB();
$uid = (int)$_SESSION['user_id'];

// Nouvelle conversation depuis une annonce (bouton "Contacter")
$destId = (int)($_GET['dest'] ?? 0);
$annId  = (int)($_GET['ann']  ?? 0);
if ($destId && $destId !== $uid) {
  $cid = convId($annId, $uid, $destId);
  redirect("chat.php?conv=$cid&dest=$destId&ann=$annId");
}

// Toutes les conversations de l'utilisateur (dernier message par conversation)
$convs = $db->prepare("
  SELECT m.conversation_id,
         MAX(m.id) AS last_id,
         SUM(CASE WHEN m.destinataire=:u AND m.lu=0 THEN 1 ELSE 0 END) AS unread,
         a.id AS ann_id, a.titre AS ann_titre, a.image_principale AS ann_img, a.prix, a.prix_type,
         c.icone AS ann_ico,
         CASE WHEN m2.expediteur=:u2 THEN m2.destinataire ELSE m2.expediteur END AS other_id
  FROM messages m
  JOIN messages m2 ON m2.id = (SELECT MAX(id) FROM messages WHERE conversation_id=m.conversation_id)
  LEFT JOIN annonces a ON a.id = m.annonce_id
  LEFT JOIN categories c ON c.id = a.categorie_id
  WHERE m.expediteur=:u3 OR m.destinataire=:u4
  GROUP BY m.conversation_id, a.id, a.titre, a.image_principale, a.prix, a.prix_type, c.icone, m2.expediteur, m2.destinataire, m2.contenu
  ORDER BY last_id DESC
");
$convs->execute([':u'=>$uid,':u2'=>$uid,':u3'=>$uid,':u4'=>$uid]);
$convs = $convs->fetchAll();

// Enrichir avec infos de l'interlocuteur + dernier message
$conversations = [];
foreach ($convs as $cv) {
  $otherId = (int)$cv['other_id'];
  $other = $db->prepare("SELECT id,prenom,nom,avatar FROM utilisateurs WHERE id=:id");
  $other->execute([':id'=>$otherId]); $other = $other->fetch();
  if (!$other) continue;
  $lastMsg = $db->prepare("SELECT contenu,expediteur,cree_le FROM messages WHERE conversation_id=:c ORDER BY id DESC LIMIT 1");
  $lastMsg->execute([':c'=>$cv['conversation_id']]); $lastMsg=$lastMsg->fetch();
  $cv['other'] = $other;
  $cv['last_msg'] = $lastMsg;
  $cv['other_av'] = avatarUrl($other['avatar']);
  $conversations[] = $cv;
}

// Marquer messages lus de toutes les convs
$db->prepare("UPDATE messages SET lu=1 WHERE destinataire=:u")->execute([':u'=>$uid]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token'] ?>">
<title>Messages — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>

<div class="page">
<div class="wrap" style="padding:24px 20px 48px">

  <div class="sec-head" style="margin-bottom:20px">
    <h1 style="font-family:var(--fh);font-size:1.5rem">✉️ Mes messages</h1>
  </div>

  <?php if (empty($conversations)): ?>
    <div class="empty">
      <div class="empty-ico">✉️</div>
      <h2>Aucun message</h2>
      <p>Vous n'avez pas encore de conversation. Contactez un vendeur depuis une annonce !</p>
      <a href="../annonces/index.php" class="btn btn-prim">Parcourir les annonces</a>
    </div>
  <?php else: ?>
    <div class="card" style="overflow:hidden">
      <?php foreach ($conversations as $cv):
        $o     = $cv['other'];
        $ini   = initiales($o['prenom'], $o['nom']);
        $avUrl = $cv['other_av'];
        $preview = $cv['last_msg']['contenu'] ?? '';
        $isMine  = ($cv['last_msg']['expediteur'] ?? 0) == $uid;
        $chatUrl = "chat.php?conv={$cv['conversation_id']}&dest={$o['id']}" . ($cv['ann_id'] ? "&ann={$cv['ann_id']}" : '');
      ?>
      <a href="<?= $chatUrl ?>" class="conv-item <?= $cv['unread']>0?'unread':'' ?>"
         style="display:flex;text-decoration:none;color:inherit">
        <div class="conv-av">
          <?php if ($avUrl): ?><img src="<?= $avUrl ?>" alt=""><?php else: ?><?= $ini ?><?php endif; ?>
        </div>
        <div class="conv-info">
          <div class="conv-name"><?= clean($o['prenom'].' '.$o['nom']) ?></div>
          <?php if ($cv['ann_titre']): ?>
            <div style="font-size:.68rem;color:var(--gold);margin-bottom:2px">📢 <?= clean(mb_substr($cv['ann_titre'],0,35)) ?>…</div>
          <?php endif; ?>
          <div class="conv-preview">
            <?= $isMine ? 'Vous : ' : '' ?><?= clean(mb_substr($preview,0,55)) ?>…
          </div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:5px;flex-shrink:0">
          <div class="conv-time"><?= tempsRelatif($cv['last_msg']['cree_le'] ?? '') ?></div>
          <?php if ($cv['unread'] > 0): ?>
            <span style="background:var(--gold);color:#0d0d10;border-radius:10px;padding:1px 7px;font-size:.68rem;font-weight:700"><?= $cv['unread'] ?></span>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
</div>
<script src="../js/main.js"></script>
</body></html>
