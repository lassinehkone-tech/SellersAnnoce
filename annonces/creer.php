<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db  = getDB();
$uid = (int)$_SESSION['user_id'];

$errors = []; $success = '';
$cats   = $db->query("SELECT * FROM categories WHERE actif=1 ORDER BY ordre")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST' && verifierCSRF($_POST['csrf_token']??'')) {
  $titre    = clean($_POST['titre']      ?? '');
  $catId    = (int)($_POST['categorie']  ?? 0);
  $desc     = clean($_POST['description']?? '');
  $prix     = $_POST['prix']==='' ? null : (int)$_POST['prix'];
  $prixType = clean($_POST['prix_type']  ?? 'fixe');
  $loc      = clean($_POST['localisation']??'');
  $etat     = clean($_POST['etat']       ?? '');
  $statut   = isset($_POST['brouillon']) ? 'brouillon' : 'en_attente';

  if (!$titre)               $errors[]='Le titre est requis.';
  if (!$catId)               $errors[]='La catégorie est requise.';
  if (strlen($desc)<20)      $errors[]='La description doit contenir au moins 20 caractères.';
  if (!in_array($prixType,['fixe','negociable','gratuit','echange'])) $errors[]='Type de prix invalide.';

  if (empty($errors)) {
    // Slug unique
    $slug = slugify($titre);
    $base = $slug; $i = 1;
    while ($db->prepare("SELECT id FROM annonces WHERE slug=:s")->execute([':s'=>$slug]) && $db->prepare("SELECT id FROM annonces WHERE slug=:s")->execute([':s'=>$slug]) && (function() use ($db,$slug){ $s=$db->prepare("SELECT id FROM annonces WHERE slug=:s"); $s->execute([':s'=>$slug]); return (bool)$s->fetch(); })()) {
      $slug = $base.'-'.($i++);
    }
    // Vérif slug propre
    $stSlug=$db->prepare("SELECT id FROM annonces WHERE slug=:s");
    $stSlug->execute([':s'=>$slug]);
    if ($stSlug->fetch()) { $slug=$base.'-'.time(); }

    // Upload image
    $imgName = null;
    if (isset($_FILES['image']) && $_FILES['image']['error']===0) {
      $imgName = uploadImage($_FILES['image'], UPLOAD_DIR.'annonces/');
      if (!$imgName) $errors[]='Image invalide (JPG/PNG/WEBP, max 5 Mo).';
    }

    if (empty($errors)) {
      $db->prepare("INSERT INTO annonces (user_id,categorie_id,titre,slug,description,prix,prix_type,localisation,etat,statut,image_principale)
                    VALUES(:u,:c,:t,:s,:d,:p,:pt,:l,:e,:st,:img)")
         ->execute([':u'=>$uid,':c'=>$catId,':t'=>$titre,':s'=>$slug,':d'=>$desc,
                    ':p'=>$prixType==='gratuit'||$prixType==='echange'?null:$prix,
                    ':pt'=>$prixType,':l'=>$loc,':e'=>$etat?:null,':st'=>$statut,':img'=>$imgName]);
      $annId = (int)$db->lastInsertId();
      redirect("detail.php?id=$annId&created=1");
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Déposer une annonce — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="bfx"></div><div class="bgrid"></div>
<?php include '../includes/navbar.php'; ?>

<div class="page">
<div class="wrap-sm" style="padding:28px 20px 56px">

  <div class="sec-head" style="margin-bottom:20px">
    <div>
      <h1 style="font-family:var(--fh);font-size:1.7rem">📢 Déposer une annonce</h1>
      <p style="color:var(--text3);font-size:.84rem;margin-top:4px">Gratuit · Rapide · Visible immédiatement après validation</p>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-err">⚠️ <?= implode('<br>',$errors) ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

      <div style="padding:26px 28px">
        <!-- Infos de base -->
        <div class="form-sec">📋 Informations de base</div>
        <div class="fg2">
          <label>Titre de l'annonce <span class="req">*</span></label>
          <input type="text" name="titre" value="<?= clean($_POST['titre']??'') ?>"
                 placeholder="Ex : iPhone 14 Pro Max 256 Go – Très bon état"
                 required data-max="150">
        </div>
        <div class="frow">
          <div class="fg2">
            <label>Catégorie <span class="req">*</span></label>
            <select name="categorie" required>
              <option value="">— Choisir —</option>
              <?php foreach ($cats as $c): ?>
                <option value="<?= $c['id'] ?>" <?= ($_POST['categorie']??'')==$c['id']?'selected':'' ?>>
                  <?= $c['icone'] ?> <?= clean($c['nom']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="fg2">
            <label>État de l'article</label>
            <select name="etat">
              <option value="">— Non concerné —</option>
              <option value="neuf"        <?= ($_POST['etat']??'')==='neuf'?       'selected':'' ?>>✨ Neuf</option>
              <option value="tres_bon"    <?= ($_POST['etat']??'')==='tres_bon'?   'selected':'' ?>>👍 Très bon état</option>
              <option value="bon"         <?= ($_POST['etat']??'')==='bon'?        'selected':'' ?>>✔ Bon état</option>
              <option value="passable"    <?= ($_POST['etat']??'')==='passable'?   'selected':'' ?>>⚠ État passable</option>
              <option value="pour_pieces" <?= ($_POST['etat']??'')==='pour_pieces'?'selected':'' ?>>🔧 Pour pièces</option>
            </select>
          </div>
        </div>

        <div class="fg2">
          <label>Description détaillée <span class="req">*</span></label>
          <textarea name="description" rows="5" placeholder="Décrivez votre article en détail : caractéristiques, état, raison de la vente, inclus avec l'article…" required data-max="3000"><?= clean($_POST['description']??'') ?></textarea>
        </div>

        <!-- Prix -->
        <div class="form-sec">💰 Prix</div>
        <div class="fg2">
          <label>Type de prix <span class="req">*</span></label>
          <div class="radio-group">
            <?php foreach (['fixe'=>'Prix fixe','negociable'=>'Négociable','gratuit'=>'Gratuit','echange'=>'Échange'] as $v=>$l): ?>
            <div class="rp">
              <input type="radio" id="pt_<?= $v ?>" name="prix_type" value="<?= $v ?>"
                     <?= ($_POST['prix_type']??'fixe')===$v?'checked':'' ?>>
              <label for="pt_<?= $v ?>"><?= $l ?></label>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="fg2" id="prix-field">
          <label>Prix (FCFA)</label>
          <input type="number" name="prix" value="<?= clean($_POST['prix']??'') ?>"
                 placeholder="Ex : 150000" min="0">
        </div>

        <!-- Localisation -->
        <div class="form-sec">📍 Localisation</div>
        <div class="fg2">
          <label>Ville / Quartier</label>
          <input type="text" name="localisation" value="<?= clean($_POST['localisation']??'') ?>"
                 placeholder="Ex : Bamako, Commune V, Badalabougou">
        </div>

        <!-- Photo -->
        <div class="form-sec">📷 Photo principale</div>
        <div class="dropzone" onclick="this.querySelector('input').click()">
          <div class="dz-ico">🖼️</div>
          <p>Cliquez ou glissez une photo ici</p>
          <div class="dz-sub">JPG, PNG ou WEBP · Max 5 Mo</div>
          <input type="file" name="image" accept="image/*" class="dz-input">
        </div>
        <div class="img-previews"></div>

        <!-- Actions -->
        <div class="div"></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <button type="submit" class="btn btn-prim btn-lg">📢 Publier l'annonce</button>
          <button type="submit" name="brouillon" value="1" class="btn btn-out">💾 Enregistrer en brouillon</button>
          <a href="../index.php" class="btn btn-ghost">Annuler</a>
        </div>
        <p style="font-size:.74rem;color:var(--text3);margin-top:10px">
          ℹ️ Votre annonce sera visible après validation par notre équipe (généralement rapide).
        </p>
      </div>
    </form>
  </div>

</div>
</div>

<script>
// Masquer le champ prix si gratuit/échange
document.querySelectorAll('[name="prix_type"]').forEach(r => {
  r.addEventListener('change', () => {
    const hide = ['gratuit','echange'].includes(r.value);
    document.getElementById('prix-field').style.display = hide ? 'none' : 'flex';
  });
});
const cur = document.querySelector('[name="prix_type"]:checked');
if (cur && ['gratuit','echange'].includes(cur.value))
  document.getElementById('prix-field').style.display='none';
</script>
<script src="../js/main.js"></script>
</body>
</html>
