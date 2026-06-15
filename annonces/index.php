<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
$db = getDB();

$q       = clean($_GET['q']        ?? '');
$cat     = (int)($_GET['cat']      ?? 0);
$pmax    = (int)($_GET['pmax']     ?? 0);
$lieu    = clean($_GET['lieu']     ?? '');
$etat    = clean($_GET['etat']     ?? '');
$tri     = in_array($_GET['tri']??'',['recent','prix_asc','prix_desc','vues']) ? $_GET['tri'] : 'recent';
$page    = max(1,(int)($_GET['page']??1));
$perPage = 12;

$where  = ["a.statut='publiee'"];
$params = [];
if ($q)    { $where[]="(a.titre LIKE :q OR a.description LIKE :q2)"; $params[':q']="%$q%"; $params[':q2']="%$q%"; }
if ($cat)  { $where[]="a.categorie_id=:cat";      $params[':cat']=$cat; }
if ($pmax) { $where[]="(a.prix<=:pmax OR a.prix IS NULL)"; $params[':pmax']=$pmax; }
if ($lieu) { $where[]="a.localisation LIKE :lieu"; $params[':lieu']="%$lieu%"; }
if ($etat) { $where[]="a.etat=:etat";              $params[':etat']=$etat; }

$wSQL  = 'WHERE '.implode(' AND ',$where);
$oSQL  = match($tri){ 'prix_asc'=>'ORDER BY a.prix ASC','prix_desc'=>'ORDER BY a.prix DESC','vues'=>'ORDER BY a.vues DESC', default=>'ORDER BY a.cree_le DESC' };

$total  = (int)$db->prepare("SELECT COUNT(*) FROM annonces a $wSQL")->execute($params) ? ($db->prepare("SELECT COUNT(*) FROM annonces a $wSQL")->execute($params) ?: 0) : 0;
$stC    = $db->prepare("SELECT COUNT(*) FROM annonces a $wSQL"); $stC->execute($params); $total=(int)$stC->fetchColumn();
$pages  = max(1,ceil($total/$perPage));

$sql = "SELECT a.*,c.nom cnom,c.icone cico,u.prenom,u.nom unom,u.ville uvil
  FROM annonces a JOIN categories c ON c.id=a.categorie_id JOIN utilisateurs u ON u.id=a.user_id
  $wSQL $oSQL LIMIT :lim OFFSET :off";
$st = $db->prepare($sql);
foreach ($params as $k=>$v) $st->bindValue($k,$v);
$st->bindValue(':lim',$perPage,PDO::PARAM_INT);
$st->bindValue(':off',($page-1)*$perPage,PDO::PARAM_INT);
$st->execute();
$annonces = $st->fetchAll();

$cats = $db->query("SELECT * FROM categories WHERE actif=1 ORDER BY ordre")->fetchAll();

$favs = [];
if (estConnecte()) {
  $sf=$db->prepare("SELECT annonce_id FROM favoris WHERE user_id=:u");
  $sf->execute([':u'=>$_SESSION['user_id']]); $favs=array_column($sf->fetchAll(),'annonce_id');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token'] ?>">
<title><?= $q?"Résultats pour « $q » — ":"Toutes les annonces — " ?><?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>

<div class="page">
<div class="wrap" style="padding:24px 20px 48px">

  <!-- Titre -->
  <div class="sec-head" style="margin-bottom:20px">
    <div>
      <h1 style="font-family:var(--fh);font-size:1.6rem;margin-bottom:4px">
        <?= $q ? "Résultats pour « <em>$q</em> »" : "Toutes les annonces" ?>
      </h1>
      <p style="color:var(--text3);font-size:.84rem"><?= $total ?> annonce<?= $total!=1?'s':'' ?> trouvée<?= $total!=1?'s':'' ?></p>
    </div>
    <a href="../annonces/creer.php" class="btn btn-prim">+ Déposer une annonce</a>
  </div>

  <!-- Catégories rapides -->
  <div style="display:flex;gap:7px;flex-wrap:wrap;margin-bottom:18px;overflow-x:auto;padding-bottom:4px">
    <a href="index.php<?= $q?"?q=$q":'' ?>" class="cat-pill <?= !$cat?'active':'' ?>">🏠 Toutes</a>
    <?php foreach ($cats as $c): ?>
      <a href="?<?= http_build_query(array_merge($_GET,['cat'=>$c['id'],'page'=>1])) ?>"
         class="cat-pill <?= $cat==$c['id']?'active':'' ?>">
        <?= $c['icone'] ?> <?= clean($c['nom']) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Filtres -->
  <form method="GET" action="index.php" class="filters">
    <div class="fg" style="flex:2;min-width:160px">
      <label>🔍 Mot-clé</label>
      <input type="text" name="q" value="<?= $q ?>" placeholder="Que cherchez-vous ?">
    </div>
    <div class="fg">
      <label>📍 Lieu</label>
      <input type="text" name="lieu" value="<?= $lieu ?>" placeholder="Ville, quartier…">
    </div>
    <div class="fg">
      <label>💰 Prix max (FCFA)</label>
      <input type="number" name="pmax" value="<?= $pmax?:'' ?>" placeholder="Illimité" min="0">
    </div>
    <div class="fg">
      <label>📦 État</label>
      <select name="etat">
        <option value="">Tous états</option>
        <option value="neuf"       <?= $etat==='neuf'?       'selected':'' ?>>✨ Neuf</option>
        <option value="tres_bon"   <?= $etat==='tres_bon'?   'selected':'' ?>>👍 Très bon</option>
        <option value="bon"        <?= $etat==='bon'?        'selected':'' ?>>✔ Bon</option>
        <option value="passable"   <?= $etat==='passable'?   'selected':'' ?>>⚠ Passable</option>
        <option value="pour_pieces"<?= $etat==='pour_pieces'?'selected':'' ?>>🔧 Pour pièces</option>
      </select>
    </div>
    <div class="fg">
      <label>↕️ Trier</label>
      <select name="tri">
        <option value="recent"    <?= $tri==='recent'?   'selected':'' ?>>Plus récentes</option>
        <option value="prix_asc"  <?= $tri==='prix_asc'? 'selected':'' ?>>Prix croissant</option>
        <option value="prix_desc" <?= $tri==='prix_desc'?'selected':'' ?>>Prix décroissant</option>
        <option value="vues"      <?= $tri==='vues'?     'selected':'' ?>>Plus vues</option>
      </select>
    </div>
    <input type="hidden" name="cat" value="<?= $cat ?>">
    <div style="display:flex;gap:7px;align-items:flex-end">
      <button type="submit" class="btn btn-prim">Filtrer</button>
      <?php if ($q||$cat||$lieu||$pmax||$etat): ?>
        <a href="index.php" class="btn btn-ghost btn-sm">✕ Reset</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Grille -->
  <?php if (empty($annonces)): ?>
    <div class="empty">
      <div class="empty-ico">🔍</div>
      <h2>Aucune annonce trouvée</h2>
      <p>Essayez avec d'autres critères ou <a href="index.php" style="color:var(--gold)">réinitialisez les filtres</a>.</p>
    </div>
  <?php else: ?>
    <div class="ann-grid">
      <?php foreach ($annonces as $a): $fav=in_array($a['id'],$favs); ?>
        <div class="ann-card" onclick="location.href='detail.php?id=<?= $a['id'] ?>'">
          <div class="ann-img">
            <?php if ($a['image_principale']): ?><img src="../uploads/annonces/<?= clean($a['image_principale']) ?>" alt=""><?php else: ?><?= $a['cico'] ?><?php endif; ?>
            <div class="ann-badges"><span class="tag tag-cat"><?= $a['cico'] ?> <?= clean($a['cnom']) ?></span></div>
            <?php if (estConnecte()): ?><button class="fav-btn <?= $fav?'on':'' ?>" data-id="<?= $a['id'] ?>" data-root="../"><?= $fav?'❤️':'🤍' ?></button><?php endif; ?>
          </div>
          <div class="ann-body">
            <div class="ann-cat"><?= clean($a['cnom']) ?></div>
            <div class="ann-title"><a href="detail.php?id=<?= $a['id'] ?>"><?= clean($a['titre']) ?></a></div>
            <div class="ann-price"><?= formatPrix($a['prix'],$a['prix_type']) ?></div>
            <div class="ann-foot">
              <span>📍 <?= clean($a['uvil']??$a['localisation']??'—') ?></span>
              <span><?= tempsRelatif($a['cree_le']) ?></span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
      <div class="pages">
        <?php
        $base = http_build_query(array_merge($_GET,['page'=>'']));
        for ($i=1;$i<=$pages;$i++):
        ?>
          <a href="?<?= $base.$i ?>" class="pg <?= $i===$page?'on':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

</div>
</div>
<script src="../js/main.js"></script>
</body>
</html>
