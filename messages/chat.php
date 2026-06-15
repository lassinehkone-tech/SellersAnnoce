<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$convId = $_GET['conv'] ?? '';
$destId = (int)($_GET['dest'] ?? 0);
$annId  = (int)($_GET['ann']  ?? 0);

if (!$convId || !$destId || $destId === $uid) redirect('index.php');

// Vérifier que l'interlocuteur existe
$dest = $db->prepare("SELECT id,prenom,nom,avatar,ville,cree_le FROM utilisateurs WHERE id=:id AND statut=1");
$dest->execute([':id'=>$destId]); $dest=$dest->fetch();
if (!$dest) redirect('index.php');

// Vérifier que la conversation appartient bien à cet utilisateur
$checkConv = $db->prepare("SELECT COUNT(*) FROM messages WHERE conversation_id=:c AND (expediteur=:u OR destinataire=:u2)");
$checkConv->execute([':c'=>$convId,':u'=>$uid,':u2'=>$uid]);
// Si aucun message encore, c'est une nouvelle conversation — OK

// Annonce liée
$annonce = null;
if ($annId) {
  $sa = $db->prepare("SELECT a.*,c.nom AS cnom,c.icone AS cico FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.id=:id");
  $sa->execute([':id'=>$annId]); $annonce=$sa->fetch();
}

// Charger l'historique des messages
$msgs = $db->prepare("SELECT m.*,
  u.prenom, u.nom AS unom, u.avatar
  FROM messages m JOIN utilisateurs u ON u.id=m.expediteur
  WHERE m.conversation_id=:c
  ORDER BY m.cree_le ASC");
$msgs->execute([':c'=>$convId]); $msgs=$msgs->fetchAll();

// Marquer comme lus
$db->prepare("UPDATE messages SET lu=1 WHERE conversation_id=:c AND destinataire=:u AND lu=0")
   ->execute([':c'=>$convId,':u'=>$uid]);

// ID du dernier message (pour le polling)
$lastId = !empty($msgs) ? (int)end($msgs)['id'] : 0;

$destIni  = initiales($dest['prenom'], $dest['nom']);
$destAvUrl= avatarUrl($dest['avatar']);
$myIni    = initiales($_SESSION['user_prenom']??'?', $_SESSION['user_nom_famille']??'?');
$myAvUrl  = avatarUrl($_SESSION['user_avatar']??'');

// Grouper les messages par jour
function groupByDay(array $msgs): array {
  $groups = [];
  foreach ($msgs as $m) {
    $day = date('Y-m-d', strtotime($m['cree_le']));
    $groups[$day][] = $m;
  }
  return $groups;
}
$grouped = groupByDay($msgs);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token'] ?>">
<title>Chat avec <?= clean($dest['prenom'].' '.$dest['nom']) ?> — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>

<!-- Champs cachés pour JS -->
<input type="hidden" id="convId"   value="<?= clean($convId) ?>">
<input type="hidden" id="destId"   value="<?= $destId ?>">
<input type="hidden" id="annId"    value="<?= $annId ?>">
<input type="hidden" id="lastMsgId" value="<?= $lastId ?>">
<input type="hidden" id="chatRoot"  value="../">

<div class="page">
<div class="wrap" style="padding:20px 20px 0">

  <!-- Breadcrumb -->
  <div class="breadcrumb" style="margin-bottom:14px">
    <a href="../index.php">Accueil</a>
    <span class="breadcrumb-sep">›</span>
    <a href="index.php">Messages</a>
    <span class="breadcrumb-sep">›</span>
    <span><?= clean($dest['prenom'].' '.$dest['nom']) ?></span>
  </div>

  <div style="display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start">

    <!-- Zone chat principale -->
    <div class="card" style="overflow:hidden;display:flex;flex-direction:column;height:calc(100vh - 160px)">

      <!-- Header conversation -->
      <div class="chat-conv-head">
        <a href="index.php" class="btn btn-ghost btn-sm" style="padding:4px 8px">← Retour</a>
        <a href="../profil.php?id=<?= $destId ?>" style="display:flex;align-items:center;gap:10px;text-decoration:none;flex:1">
          <div class="h-av">
            <?php if ($destAvUrl): ?><img src="<?= $destAvUrl ?>" alt=""><?php else: ?><?= $destIni ?><?php endif; ?>
          </div>
          <div>
            <div class="h-name"><?= clean($dest['prenom'].' '.$dest['nom']) ?></div>
            <?php if ($dest['ville']): ?>
              <div class="h-ann">📍 <?= clean($dest['ville']) ?></div>
            <?php endif; ?>
          </div>
        </a>
        <?php if ($annonce): ?>
          <a href="../annonces/detail.php?id=<?= $annonce['id'] ?>" class="btn btn-out btn-sm">
            <?= $annonce['cico'] ?> Voir l'annonce
          </a>
        <?php endif; ?>
      </div>

      <!-- Aperçu de l'annonce -->
      <?php if ($annonce): ?>
      <div style="padding:10px 16px;border-bottom:1px solid var(--bdr);background:var(--bg2)">
        <a href="../annonces/detail.php?id=<?= $annonce['id'] ?>" class="ann-preview-card" style="text-decoration:none">
          <div class="ann-prev-img">
            <?php if ($annonce['image_principale']): ?>
              <img src="../uploads/annonces/<?= clean($annonce['image_principale']) ?>" alt="">
            <?php else: ?>
              <?= $annonce['cico'] ?>
            <?php endif; ?>
          </div>
          <div class="ann-prev-info">
            <div class="t"><?= clean(mb_substr($annonce['titre'],0,50)) ?>…</div>
            <div class="p"><?= formatPrix($annonce['prix'],$annonce['prix_type'],false) ?></div>
          </div>
        </a>
      </div>
      <?php endif; ?>

      <!-- Corps de la conversation -->
      <div class="chat-conv-body" id="chatBody">
        <?php if (empty($msgs)): ?>
          <div class="chat-empty" style="flex:1">
            <div class="chat-empty-ico">💬</div>
            <h3>Démarrez la conversation</h3>
            <p style="font-size:.84rem;color:var(--text3);text-align:center">
              Envoyez votre premier message à <?= clean($dest['prenom']) ?> !
            </p>
          </div>
        <?php else: ?>
          <?php foreach ($grouped as $day => $dayMsgs):
            $label = '';
            $ts = strtotime($day);
            $today = strtotime(date('Y-m-d'));
            $yesterday = $today - 86400;
            if ($ts === $today)       $label = "Aujourd'hui";
            elseif ($ts === $yesterday) $label = "Hier";
            else                        $label = date('d/m/Y', $ts);
          ?>
            <div class="msg-day"><?= $label ?></div>
            <?php foreach ($dayMsgs as $m):
              $isMe = ($m['expediteur'] == $uid);
              $mAv  = avatarUrl($m['avatar']);
              $mIni = initiales($m['prenom'], $m['unom']);
              $heure = date('H:i', strtotime($m['cree_le']));
            ?>
            <div class="bubble-wrap <?= $isMe ? 'me' : '' ?>">
              <div class="bubble-av">
                <?php if ($mAv): ?><img src="<?= $mAv ?>" alt=""><?php else: ?><?= $mIni ?><?php endif; ?>
              </div>
              <div>
                <div class="bubble <?= $isMe ? 'me' : 'them' ?>">
                  <?= nl2br(clean($m['contenu'])) ?>
                  <div class="bubble-meta <?= $isMe ? '' : 'them' ?>">
                    <?= $heure ?><?= ($isMe && $m['lu']) ? ' ✓✓' : ($isMe ? ' ✓' : '') ?>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Zone de saisie -->
      <div class="chat-conv-footer">
        <textarea id="chatInput" placeholder="Écrivez votre message… (Entrée pour envoyer, Maj+Entrée pour sauter une ligne)" rows="1"></textarea>
        <button class="chat-send-btn" id="chatSend" title="Envoyer">➤</button>
      </div>
    </div>

    <!-- Sidebar profil vendeur -->
    <div style="display:flex;flex-direction:column;gap:14px">

      <!-- Carte profil -->
      <div class="side-card">
        <div style="text-align:center;padding-bottom:14px;border-bottom:1px solid var(--bdr);margin-bottom:14px">
          <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--gold),#b8892c);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:1.6rem;font-weight:700;color:#0d0d10;margin:0 auto 10px;overflow:hidden;border:3px solid rgba(212,168,67,.3)">
            <?php if ($destAvUrl): ?><img src="<?= $destAvUrl ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= $destIni ?><?php endif; ?>
          </div>
          <div style="font-weight:600;font-size:.94rem"><?= clean($dest['prenom'].' '.$dest['nom']) ?></div>
          <?php if ($dest['ville']): ?>
            <div style="font-size:.76rem;color:var(--text3);margin-top:3px">📍 <?= clean($dest['ville']) ?></div>
          <?php endif; ?>
          <div style="font-size:.72rem;color:var(--text3);margin-top:3px">Membre depuis <?= date('Y',strtotime($dest['cree_le'])) ?></div>
        </div>
        <a href="../profil.php?id=<?= $destId ?>" class="btn btn-out btn-sm btn-full">Voir le profil</a>
      </div>

      <!-- Annonce liée -->
      <?php if ($annonce): ?>
      <div class="side-card">
        <h3>Annonce concernée</h3>
        <a href="../annonces/detail.php?id=<?= $annonce['id'] ?>" style="display:block;text-decoration:none">
          <div style="height:100px;background:var(--bg3);border-radius:var(--rs);display:flex;align-items:center;justify-content:center;font-size:2.5rem;overflow:hidden;margin-bottom:10px">
            <?php if ($annonce['image_principale']): ?>
              <img src="../uploads/annonces/<?= clean($annonce['image_principale']) ?>" alt="" style="width:100%;height:100%;object-fit:cover">
            <?php else: ?><?= $annonce['cico'] ?><?php endif; ?>
          </div>
          <div style="font-size:.84rem;font-weight:600;color:var(--text);margin-bottom:4px"><?= clean(mb_substr($annonce['titre'],0,50)) ?></div>
          <div style="font-size:.88rem;color:var(--gold);font-weight:700"><?= formatPrix($annonce['prix'],$annonce['prix_type'],false) ?></div>
        </a>
      </div>
      <?php endif; ?>

      <!-- Autres annonces du vendeur -->
      <?php
      $autresAnn = $db->prepare("SELECT a.*,c.icone FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.user_id=:u AND a.statut='publiee'" . ($annId ? " AND a.id!=:ann" : "") . " ORDER BY a.cree_le DESC LIMIT 3");
      $params = [':u'=>$destId]; if ($annId) $params[':ann']=$annId;
      $autresAnn->execute($params); $autresAnn=$autresAnn->fetchAll();
      if ($autresAnn): ?>
      <div class="side-card">
        <h3>Autres annonces de <?= clean($dest['prenom']) ?></h3>
        <?php foreach ($autresAnn as $aa): ?>
        <a href="../annonces/detail.php?id=<?= $aa['id'] ?>" style="display:flex;gap:9px;align-items:center;padding:8px 0;border-bottom:1px solid var(--bdr2);text-decoration:none">
          <div style="width:38px;height:38px;border-radius:var(--rs);background:var(--bg3);display:flex;align-items:center;justify-content:center;font-size:1.1rem;overflow:hidden;flex-shrink:0">
            <?php if ($aa['image_principale']): ?><img src="../uploads/annonces/<?= clean($aa['image_principale']) ?>" alt="" style="width:100%;height:100%;object-fit:cover"><?php else: ?><?= $aa['icone'] ?><?php endif; ?>
          </div>
          <div style="flex:1;min-width:0">
            <div style="font-size:.78rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= clean($aa['titre']) ?></div>
            <div style="font-size:.73rem;color:var(--gold)"><?= formatPrix($aa['prix'],$aa['prix_type'],false) ?></div>
          </div>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Sécurité -->
      <div class="side-card" style="background:rgba(212,168,67,.05);border-color:rgba(212,168,67,.2)">
        <div style="font-size:.72rem;color:var(--text3);line-height:1.6">
          🔒 <strong style="color:var(--gold2)">Conseil de sécurité</strong><br>
          Ne communiquez jamais vos coordonnées bancaires. Préférez les transactions en personne.
        </div>
      </div>

    </div>
  </div>
</div>
</div>

<style>
.ann-preview-card{transition:background var(--t)}
.ann-preview-card:hover{background:var(--bg2)}
</style>
<script src="../js/main.js"></script>
</body>
</html>
