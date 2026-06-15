<?php
define('ROOT','');
require_once __DIR__.'/includes/config.php';
$db = getDB();

$stats = $db->query("SELECT
  (SELECT COUNT(*) FROM annonces     WHERE statut='publiee') AS nb_ann,
  (SELECT COUNT(*) FROM utilisateurs WHERE statut=1)         AS nb_usr,
  (SELECT COUNT(*) FROM categories   WHERE actif=1)          AS nb_cat")->fetch();

$cats = $db->query("SELECT c.*,COUNT(a.id) nb FROM categories c
  LEFT JOIN annonces a ON a.categorie_id=c.id AND a.statut='publiee'
  WHERE c.actif=1 GROUP BY c.id ORDER BY c.ordre")->fetchAll();

$recentes = $db->query("SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.ville uvil
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  WHERE a.statut='publiee' ORDER BY a.cree_le DESC LIMIT 8")->fetchAll();

$vedette = $db->query("SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.ville uvil
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  WHERE a.statut='publiee' ORDER BY a.vues DESC LIMIT 4")->fetchAll();

$favs = [];
if (estConnecte()) {
  $sf = $db->prepare("SELECT annonce_id FROM favoris WHERE user_id=:u");
  $sf->execute([':u'=>$_SESSION['user_id']]); $favs = array_column($sf->fetchAll(),'annonce_id');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token'] ?>">
<title><?= SITE_NAME ?> — Achetez &amp; Vendez au Mali</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include 'includes/navbar.php'; ?>

<div class="page">

<!-- Hero -->
<section class="hero wrap">
  <p class="hero-eyebrow">Plateforme N°1 au Mali</p>
  <h1 class="hero-title">Achetez, Vendez,<br><em>Connectez-vous</em></h1>
  <p class="hero-sub">Des milliers d'annonces en immobilier, véhicules, électronique, emploi et bien plus. Déposez gratuitement en 2 minutes.</p>
  <div class="hero-ctas">
    <a href="annonces/index.php" class="btn btn-prim btn-lg">🔍 Parcourir les annonces</a>
    <a href="annonces/creer.php" class="btn btn-out btn-lg">+ Déposer une annonce</a>
  </div>
  <div class="hero-kpis">
    <div><div class="kpi-v"><?= number_format($stats['nb_ann'],0,',',' ') ?>+</div><div class="kpi-l">Annonces actives</div></div>
    <div><div class="kpi-v"><?= number_format($stats['nb_usr'],0,',',' ') ?>+</div><div class="kpi-l">Membres inscrits</div></div>
    <div><div class="kpi-v"><?= $stats['nb_cat'] ?></div><div class="kpi-l">Catégories</div></div>
  </div>
</section>

<!-- Catégories -->
<section class="wrap" style="padding-bottom:36px">
  <div class="sec-head"><h2 class="sec-title">Parcourir par catégorie</h2></div>
  <div class="cat-grid">
    <?php foreach ($cats as $c): ?>
    <a href="annonces/index.php?cat=<?= $c['id'] ?>" class="cat-item">
      <div class="cat-item-ico"><?= $c['icone'] ?></div>
      <div class="cat-item-name"><?= clean($c['nom']) ?></div>
      <div class="cat-item-nb"><?= $c['nb'] ?> annonce<?= $c['nb']!=1?'s':'' ?></div>
    </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- À la une -->
<?php if ($vedette): ?>
<section class="wrap" style="padding-bottom:36px">
  <div class="sec-head">
    <h2 class="sec-title">⭐ À la une</h2>
    <a href="annonces/index.php?tri=vues" class="sec-link">Voir tout →</a>
  </div>
  <div class="ann-grid">
    <?php foreach ($vedette as $a): $fav=in_array($a['id'],$favs); ?>
    <div class="ann-card" onclick="location.href='annonces/detail.php?id=<?= $a['id'] ?>'">
      <div class="ann-img">
        <?php if ($a['image_principale']): ?><img src="uploads/annonces/<?= clean($a['image_principale']) ?>" alt=""><?php else: ?><?= $a['cico'] ?><?php endif; ?>
        <div class="ann-badges"><span class="tag tag-cat"><?= $a['cico'] ?> <?= clean($a['cnom']) ?></span></div>
        <?php if (estConnecte()): ?><button class="fav-btn <?= $fav?'on':'' ?>" data-id="<?= $a['id'] ?>" data-root=""><?= $fav?'❤️':'🤍' ?></button><?php endif; ?>
      </div>
      <div class="ann-body">
        <div class="ann-cat"><?= clean($a['cnom']) ?></div>
        <div class="ann-title"><a href="annonces/detail.php?id=<?= $a['id'] ?>"><?= clean($a['titre']) ?></a></div>
        <div class="ann-price"><?= formatPrix($a['prix'],$a['prix_type']) ?></div>
        <div class="ann-foot"><span>📍 <?= clean($a['uvil']??'—') ?></span><span>👁 <?= $a['vues'] ?></span></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Récentes -->
<section class="wrap" style="padding-bottom:48px">
  <div class="sec-head">
    <h2 class="sec-title">🕐 Annonces récentes</h2>
    <a href="annonces/index.php" class="sec-link">Voir tout →</a>
  </div>
  <div class="ann-grid">
    <?php foreach ($recentes as $a): $fav=in_array($a['id'],$favs); ?>
    <div class="ann-card" onclick="location.href='annonces/detail.php?id=<?= $a['id'] ?>'">
      <div class="ann-img">
        <?php if ($a['image_principale']): ?><img src="uploads/annonces/<?= clean($a['image_principale']) ?>" alt=""><?php else: ?><?= $a['cico'] ?><?php endif; ?>
        <div class="ann-badges"><span class="tag tag-cat"><?= $a['cico'] ?></span></div>
        <?php if (estConnecte()): ?><button class="fav-btn <?= $fav?'on':'' ?>" data-id="<?= $a['id'] ?>" data-root=""><?= $fav?'❤️':'🤍' ?></button><?php endif; ?>
      </div>
      <div class="ann-body">
        <div class="ann-cat"><?= clean($a['cnom']) ?></div>
        <div class="ann-title"><a href="annonces/detail.php?id=<?= $a['id'] ?>"><?= clean($a['titre']) ?></a></div>
        <div class="ann-price"><?= formatPrix($a['prix'],$a['prix_type']) ?></div>
        <div class="ann-foot">
          <span>📍 <?= clean($a['uvil']??'—') ?></span>
          <span><?= tempsRelatif($a['cree_le']) ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center"><a href="annonces/index.php" class="btn btn-out btn-lg">Voir toutes les annonces →</a></div>
</section>

<!-- CTA inscription -->
<?php if (!estConnecte()): ?>
<div style="background:var(--bg2);border-top:1px solid var(--bdr);border-bottom:1px solid var(--bdr);padding:52px 0">
  <div class="wrap" style="text-align:center">
    <h2 style="font-family:var(--fh);font-size:2rem;margin-bottom:10px">Rejoignez <?= SITE_NAME ?></h2>
    <p style="color:var(--text2);margin-bottom:22px;max-width:420px;margin-left:auto;margin-right:auto">Publiez vos annonces gratuitement. Chattez directement avec les vendeurs.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a href="inscription.php" class="btn btn-prim btn-lg">Créer un compte</a>
      <a href="connexion.php" class="btn btn-out btn-lg">Se connecter</a>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Footer -->
<footer class="footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="footer-brand">📢 <?= SITE_NAME ?></div>
        <div class="footer-desc">La plateforme d'annonces de référence au Mali. Achetez et vendez en toute confiance.</div>
      </div>
      <div class="footer-col">
        <div class="footer-col-t">Catégories</div>
        <?php foreach (array_slice($cats,0,5) as $c): ?>
        <a href="annonces/index.php?cat=<?= $c['id'] ?>"><?= $c['icone'] ?> <?= clean($c['nom']) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="footer-col">
        <div class="footer-col-t">Mon espace</div>
        <a href="<?= estConnecte()?'mon-compte.php':'connexion.php' ?>">Mon profil</a>
        <a href="annonces/mes-annonces.php">Mes annonces</a>
        <a href="annonces/favoris.php">Mes favoris</a>
        <a href="messages/index.php">Messages</a>
      </div>
      <div class="footer-col">
        <div class="footer-col-t">Aide</div>
        <a href="#">Comment vendre ?</a><a href="#">Sécurité</a><a href="#">CGU</a><a href="#">Contact</a>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> <?= SITE_NAME ?>. Tous droits réservés.</span>
      <span>Fait avec ❤️ au Mali</span>
    </div>
  </div>
</footer>
</div>

<button id="stb" style="position:fixed;bottom:22px;right:22px;z-index:200;width:42px;height:42px;border-radius:50%;background:var(--gold);border:none;font-size:1rem;cursor:pointer;opacity:0;transition:opacity .3s;box-shadow:0 4px 14px rgba(212,168,67,.4)">↑</button>
<script src="js/main.js"></script>
</body></html>
