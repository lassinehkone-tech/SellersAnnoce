<?php
define('ROOT','');
require_once __DIR__.'/includes/config.php';
requiertConnexion();
$db  = getDB();
$uid = (int)$_SESSION['user_id'];

// Marquer toutes comme lues
$db->prepare("UPDATE notifications SET lu=1 WHERE user_id=:u AND lu=0")->execute([':u'=>$uid]);

// Charger les notifications
$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=:u ORDER BY cree_le DESC LIMIT 50");
$notifs->execute([':u'=>$uid]);
$notifs = $notifs->fetchAll();

$typeIcons = [
    'message_recu'    => '✉️',
    'annonce_publiee' => '✅',
    'annonce_refusee' => '❌',
    'favori'          => '❤️',
    'systeme'         => '🔔',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include 'includes/navbar.php'; ?>

<div class="page">
<div class="wrap-sm" style="padding:28px 20px 52px">

  <div class="sec-head" style="margin-bottom:20px">
    <h1 style="font-family:var(--fh);font-size:1.5rem">🔔 Notifications</h1>
    <?php if (!empty($notifs)): ?>
    <form method="POST" action="notifications-clear.php">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
      <button type="submit" class="btn btn-ghost btn-sm">🗑 Tout effacer</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if (empty($notifs)): ?>
    <div class="empty">
      <div class="empty-ico">🔔</div>
      <h2>Aucune notification</h2>
      <p>Vous êtes à jour !</p>
    </div>
  <?php else: ?>
    <div class="card" style="overflow:hidden">
      <?php foreach ($notifs as $n):
        $ico = $typeIcons[$n['type']] ?? '🔔';
      ?>
      <div class="notif-item <?= !$n['lu'] ? 'unread' : '' ?>">
        <div class="notif-ico"><?= $ico ?></div>
        <div class="notif-body">
          <div class="notif-title"><?= clean($n['titre']) ?></div>
          <?php if ($n['corps']): ?>
            <div class="notif-corps"><?= clean($n['corps']) ?></div>
          <?php endif; ?>
          <?php if ($n['lien']): ?>
            <a href="<?= clean($n['lien']) ?>" class="btn btn-ghost btn-xs" style="margin-top:5px;display:inline-flex">
              Voir →
            </a>
          <?php endif; ?>
        </div>
        <div class="notif-time"><?= tempsRelatif($n['cree_le']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

</div>
</div>
<script src="js/main.js"></script>
</body>
</html>
