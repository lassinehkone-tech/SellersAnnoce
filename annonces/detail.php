<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
$db = getDB();
$id = (int)($_GET['id']??0);
if (!$id) redirect('../annonces/index.php');

$stmt = $db->prepare("SELECT a.*,c.nom cnom,c.icone cico,c.id AS cid,
  u.id uid,u.prenom,u.nom unom,u.avatar uav,u.ville uvil,u.telephone utel,u.cree_le ucree,u.bio ubio,
  (SELECT COUNT(*) FROM annonces WHERE user_id=u.id AND statut='publiee') AS nb_ann_vend
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  WHERE a.id=:id AND a.statut='publiee'");
$stmt->execute([':id'=>$id]); $a=$stmt->fetch();
if (!$a) redirect('../annonces/index.php');

$uid = (int)($_SESSION['user_id']??0);
if ($uid !== (int)$a['uid'])
  $db->prepare("UPDATE annonces SET vues=vues+1 WHERE id=:id")->execute([':id'=>$id]);

$isFav = false;
if (estConnecte()) {
  $sf=$db->prepare("SELECT id FROM favoris WHERE user_id=:u AND annonce_id=:a");
  $sf->execute([':u'=>$uid,':a'=>$id]); $isFav=(bool)$sf->fetch();
}

// Toggle favori (POST)
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['toggle_fav']) && verifierCSRF($_POST['csrf_token']??'')) {
  if ($isFav) $db->prepare("DELETE FROM favoris WHERE user_id=:u AND annonce_id=:a")->execute([':u'=>$uid,':a'=>$id]);
  else        $db->prepare("INSERT IGNORE INTO favoris(user_id,annonce_id) VALUES(:u,:a)")->execute([':u'=>$uid,':a'=>$id]);
  redirect("detail.php?id=$id");
}

$similaires = $db->prepare("SELECT a.id,a.titre,a.prix,a.prix_type,a.image_principale,c.icone FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.categorie_id=:cat AND a.statut='publiee' AND a.id!=:id ORDER BY RAND() LIMIT 4");
$similaires->execute([':cat'=>$a['cid'],':id'=>$id]); $similaires=$similaires->fetchAll();

$vAvUrl   = avatarUrl($a['uav']);
$vIni     = initiales($a['prenom'],$a['unom']);
$isOwner  = $uid === (int)$a['uid'];
$convId   = ($uid && !$isOwner) ? convId($id,$uid,(int)$a['uid']) : '';

$etatLabels=['neuf'=>'✨ Neuf','tres_bon'=>'👍 Très bon','bon'=>'✔ Bon','passable'=>'⚠ Passable','pour_pieces'=>'🔧 Pour pièces'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token'] ?>">
<title><?= clean($a['titre']) ?> — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>

<div class="page">
<div class="wrap" style="padding:24px 20px 48px">

  <div class="breadcrumb">
    <a href="../index.php">Accueil</a><span class="breadcrumb-sep">›</span>
    <a href="index.php?cat=<?= $a['cid'] ?>"><?= $a['cico'] ?> <?= clean($a['cnom']) ?></a>
    <span class="breadcrumb-sep">›</span>
    <span><?= clean(mb_substr($a['titre'],0,40)) ?>…</span>
  </div>

  <div class="det-layout">

    <!-- Colonne principale -->
    <div>
      <div class="det-gallery">
        <div class="det-main-img">
          <?php if ($a['image_principale']): ?>
            <img src="../uploads/annonces/<?= clean($a['image_principale']) ?>" alt="<?= clean($a['titre']) ?>">
          <?php else: ?>
            <span style="font-size:5rem"><?= $a['cico'] ?></span>
          <?php endif; ?>
        </div>
        <div class="det-body">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px">
            <span class="tag tag-cat"><?= $a['cico'] ?> <?= clean($a['cnom']) ?></span>
            <?php if ($a['etat']): ?>
              <span class="tag tag-publiee"><?= $etatLabels[$a['etat']]??$a['etat'] ?></span>
            <?php endif; ?>
            <span style="font-size:.72rem;color:var(--text3);margin-left:auto">
              👁 <?= $a['vues']+($uid!==$a['uid']?1:0) ?> vues · <?= tempsRelatif($a['cree_le']) ?>
            </span>
          </div>

          <h1 class="det-title"><?= clean($a['titre']) ?></h1>
          <div class="det-price"><?= formatPrix($a['prix'],$a['prix_type']) ?></div>

          <div class="det-mg">
            <?php if ($a['localisation']): ?>
            <div class="dmi"><label>📍 Localisation</label><span><?= clean($a['localisation']) ?></span></div>
            <?php endif; ?>
            <div class="dmi"><label>📅 Publiée le</label><span><?= date('d/m/Y',strtotime($a['cree_le'])) ?></span></div>
            <?php if ($a['prix_type']==='negociable'): ?>
            <div class="dmi"><label>💬 Prix</label><span>Négociable</span></div>
            <?php endif; ?>
            <?php if ($a['expire_le']): ?>
            <div class="dmi"><label>⏳ Expire le</label><span><?= date('d/m/Y',strtotime($a['expire_le'])) ?></span></div>
            <?php endif; ?>
          </div>

          <div class="div"></div>
          <h3 style="font-family:var(--fh);font-size:1rem;margin-bottom:10px">📋 Description</h3>
          <div class="det-desc"><?= nl2br(clean($a['description'])) ?></div>

          <!-- Actions propriétaire -->
          <?php if ($isOwner): ?>
          <div class="div"></div>
          <div style="display:flex;gap:9px;flex-wrap:wrap">
            <a href="modifier.php?id=<?= $id ?>" class="btn btn-out btn-sm">✏️ Modifier</a>
            <a href="supprimer.php?id=<?= $id ?>" class="btn btn-red btn-sm"
               data-confirm="Supprimer définitivement cette annonce ?">🗑 Supprimer</a>
            <a href="../mon-compte.php?tab=annonces" class="btn btn-ghost btn-sm">← Mes annonces</a>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Annonces similaires -->
      <?php if ($similaires): ?>
      <div style="margin-top:28px">
        <h2 class="sec-title" style="margin-bottom:16px">Annonces similaires</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px">
          <?php foreach ($similaires as $s): ?>
          <div class="ann-card" onclick="location.href='detail.php?id=<?= $s['id'] ?>'">
            <div class="ann-img" style="height:120px"><?= $s['icone'] ?></div>
            <div class="ann-body">
              <div class="ann-title" style="font-size:.86rem"><?= clean($s['titre']) ?></div>
              <div class="ann-price" style="font-size:.92rem"><?= formatPrix($s['prix'],$s['prix_type']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Sidebar -->
    <div class="det-side">

      <!-- Carte vendeur -->
      <div class="side-card">
        <h3>Vendeur / Annonceur</h3>
        <a href="../profil.php?id=<?= $a['uid'] ?>" class="seller-row" style="text-decoration:none">
          <div class="seller-av">
            <?php if ($vAvUrl): ?><img src="<?= $vAvUrl ?>" alt=""><?php else: ?><?= $vIni ?><?php endif; ?>
          </div>
          <div>
            <div class="seller-name"><?= clean($a['prenom'].' '.$a['unom']) ?></div>
            <div class="seller-meta">
              📍 <?= clean($a['uvil']??'—') ?> · Membre depuis <?= date('Y',strtotime($a['ucree'])) ?><br>
              📢 <?= $a['nb_ann_vend'] ?> annonce<?= $a['nb_ann_vend']>1?'s':'' ?> active<?= $a['nb_ann_vend']>1?'s':'' ?>
            </div>
          </div>
        </a>

        <?php if ($a['utel'] && !$isOwner): ?>
        <div class="phone-box">
          <div class="ph-l">Téléphone</div>
          <div class="ph-n">📞 <?= clean($a['utel']) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($isOwner): ?>
          <a href="../mon-compte.php" class="btn btn-out btn-sm btn-full">Modifier mon profil</a>
        <?php elseif (estConnecte()): ?>
          <!-- Bouton CHAT -->
          <a href="../messages/chat.php?conv=<?= $convId ?>&dest=<?= $a['uid'] ?>&ann=<?= $id ?>"
             class="btn btn-prim btn-full" style="margin-bottom:8px">
            💬 Envoyer un message
          </a>
          <!-- Favori -->
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="toggle_fav" value="1">
            <button type="submit" class="btn btn-out btn-full">
              <?= $isFav ? '💛 Retirer des favoris' : '🤍 Ajouter aux favoris' ?>
            </button>
          </form>
        <?php else: ?>
          <a href="../connexion.php" class="btn btn-prim btn-full" style="margin-bottom:8px">
            💬 Contacter le vendeur
          </a>
          <a href="../inscription.php" class="btn btn-out btn-full">Créer un compte</a>
        <?php endif; ?>
      </div>

      <!-- Sécurité -->
      <div class="side-card" style="background:rgba(212,168,67,.05);border-color:rgba(212,168,67,.2)">
        <div style="font-size:.72rem;color:var(--text3);line-height:1.7">
          🔒 <strong style="color:var(--gold2)">Conseils de sécurité</strong><br>
          • Ne payez jamais à l'avance sans voir l'article<br>
          • Préférez les transactions en personne<br>
          • Ne communiquez pas vos données bancaires
        </div>
      </div>

      <!-- Signalement -->
      <div class="side-card" style="padding:12px">
        <button onclick="signalerAnnonce(<?= $id ?>)"
          style="background:none;border:none;font-size:.76rem;color:var(--text3);cursor:pointer;width:100%;text-align:left">
          🚩 Signaler cette annonce
        </button>
      </div>

    </div>
  </div>
</div>
</div>

<script>
function signalerAnnonce(id) {
  const raison = prompt('Motif du signalement :\n(arnaque, contenu inapproprié, doublon…)');
  if (!raison || !raison.trim()) return;
  fetch('../annonces/signaler.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:`annonce_id=${id}&raison=${encodeURIComponent(raison)}&csrf_token=<?= $_SESSION['csrf_token'] ?>`
  }).then(()=>alert('Signalement envoyé. Merci !'));
}
</script>
<script src="../js/main.js"></script>
</body>
</html>
