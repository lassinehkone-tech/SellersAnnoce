<?php
define('ROOT','');
require_once __DIR__.'/includes/config.php';
if (estConnecte()) redirect('index.php');
$errors=[]; $old=[];
if ($_SERVER['REQUEST_METHOD']==='POST' && verifierCSRF($_POST['csrf_token']??'')) {
  $old = [
    'nom'           => clean($_POST['nom']           ??''),
    'prenom'        => clean($_POST['prenom']         ??''),
    'email'         => clean($_POST['email']          ??''),
    'sexe'          => clean($_POST['sexe']           ??''),
    'genre'         => clean($_POST['genre']          ??''),
    'annee'         => clean($_POST['annee_naissance']??''),
    'telephone'     => clean($_POST['telephone']      ??''),
    'pays'          => clean($_POST['pays']           ??''),
    'ville'         => clean($_POST['ville']          ??''),
  ];
  $pwd = $_POST['mot_de_passe']??''; $cpw = $_POST['confirmer_mdp']??'';
  if (!$old['nom'])                           $errors[]='Nom requis.';
  if (!$old['prenom'])                        $errors[]='Prénom requis.';
  if (!filter_var($old['email'],FILTER_VALIDATE_EMAIL)) $errors[]='Email invalide.';
  if (!in_array($old['sexe'],['homme','femme','autre'])) $errors[]='Sexe requis.';
  $annee=(int)$old['annee']; $yr=(int)date('Y');
  if ($annee<1900||$annee>$yr-13)             $errors[]='Année de naissance invalide (min 13 ans).';
  if (strlen($pwd)<8)                         $errors[]='Mot de passe : min 8 caractères.';
  if ($pwd!==$cpw)                            $errors[]='Les mots de passe ne correspondent pas.';
  if (empty($_POST['cgu']))                   $errors[]='Acceptez les CGU.';
  if (empty($errors)) {
    $st=getDB()->prepare("SELECT id FROM utilisateurs WHERE email=:e"); $st->execute([':e'=>$old['email']]);
    if ($st->fetch()) $errors[]='Cet email est déjà utilisé.';
  }
  if (empty($errors)) {
    $hash=password_hash($pwd,PASSWORD_BCRYPT,['cost'=>12]);
    getDB()->prepare("INSERT INTO utilisateurs(nom,prenom,email,mot_de_passe,sexe,genre,annee_naissance,telephone,pays,ville) VALUES(:n,:p,:e,:h,:s,:g,:a,:t,:pa,:v)")
           ->execute([':n'=>$old['nom'],':p'=>$old['prenom'],':e'=>$old['email'],':h'=>$hash,':s'=>$old['sexe'],':g'=>$old['genre'],':a'=>$annee,':t'=>$old['telephone'],':pa'=>$old['pays'],':v'=>$old['ville']]);
    $id=(int)getDB()->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id']=$id; $_SESSION['user_email']=$old['email'];
    $_SESSION['user_nom']=$old['prenom'].' '.$old['nom'];
    $_SESSION['user_prenom']=$old['prenom']; $_SESSION['user_nom_famille']=$old['nom'];
    $_SESSION['user_role']='user'; $_SESSION['user_avatar']=null;
    redirect('index.php?welcome=1');
  }
}
$genres=['Homme','Femme','Non-binaire','Genre fluide','Agenre','Autre','Je préfère ne pas préciser'];
$pays=['Mali','France','Sénégal','Côte d\'Ivoire','Burkina Faso','Niger','Guinée','Cameroun','Algérie','Maroc','Autres'];
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Créer un compte — <?= SITE_NAME ?></title><link rel="stylesheet" href="css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include 'includes/navbar.php'; ?>
<div class="page"><div class="wrap-sm" style="padding:36px 20px 56px">
<div class="form-card">
<div style="padding:28px 28px 0;text-align:center">
  <div style="font-size:2rem;margin-bottom:8px">📢</div>
  <h1 style="font-family:var(--fh);font-size:1.7rem;margin-bottom:6px">Créer un compte</h1>
  <p style="color:var(--text3);font-size:.86rem">Rejoignez <?= SITE_NAME ?> gratuitement</p>
</div>
<div style="padding:22px 28px 32px">
<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors)?></div><?php endif;?>
<form method="POST" id="form-insc">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">

<div class="form-sec">👤 Identité</div>
<div class="frow">
<div class="fg2"><label>Prénom <span class="req">*</span></label><input type="text" name="prenom" value="<?= $old['prenom']??''?>" placeholder="Votre prénom" required></div>
<div class="fg2"><label>Nom <span class="req">*</span></label><input type="text" name="nom" value="<?= $old['nom']??''?>" placeholder="Votre nom" required></div>
</div>
<div class="fg2"><label>Sexe <span class="req">*</span></label>
<div class="radio-group">
<div class="rp"><input type="radio" id="sh" name="sexe" value="homme" <?= ($old['sexe']??'')==='homme'?'checked':''?>><label for="sh">♂ Homme</label></div>
<div class="rp"><input type="radio" id="sf" name="sexe" value="femme" <?= ($old['sexe']??'')==='femme'?'checked':''?>><label for="sf">♀ Femme</label></div>
<div class="rp"><input type="radio" id="sa" name="sexe" value="autre" <?= ($old['sexe']??'')==='autre'?'checked':''?>><label for="sa">⚧ Autre</label></div>
</div></div>
<div class="frow">
<div class="fg2"><label>Genre (identité)</label><select name="genre"><option value="">— Optionnel —</option><?php foreach($genres as $g):?><option value="<?= $g?>" <?= ($old['genre']??'')===$g?'selected':''?>><?= $g?></option><?php endforeach;?></select></div>
<div class="fg2"><label>Année de naissance <span class="req">*</span></label><input type="number" id="annee_naissance" name="annee_naissance" value="<?= $old['annee']??''?>" min="1900" max="<?= date('Y')-13?>" placeholder="Ex : 1995" required></div>
</div>

<div class="form-sec">📧 Compte</div>
<div class="fg2"><label>Email <span class="req">*</span></label><input type="email" id="email" name="email" value="<?= $old['email']??''?>" placeholder="votre@email.com" autocomplete="email" required></div>
<div class="fg2"><label>Mot de passe <span class="req">*</span></label><div class="eye-wrap"><input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Min. 8 caractères" autocomplete="new-password" required><button type="button" class="eye-btn">👁️</button></div><div class="pwd-bars"><div class="pwd-bar"></div><div class="pwd-bar"></div><div class="pwd-bar"></div><div class="pwd-bar"></div></div><div class="pwd-hint"></div></div>
<div class="fg2"><label>Confirmer <span class="req">*</span></label><div class="eye-wrap"><input type="password" id="confirmer_mdp" name="confirmer_mdp" placeholder="Répétez le mot de passe" autocomplete="new-password" required><button type="button" class="eye-btn">👁️</button></div></div>

<div class="form-sec">📍 Localisation (optionnel)</div>
<div class="frow">
<div class="fg2"><label>Pays</label><select name="pays"><option value="">— Sélectionner —</option><?php foreach($pays as $p):?><option value="<?= $p?>" <?= ($old['pays']??'')===$p?'selected':''?>><?= $p?></option><?php endforeach;?></select></div>
<div class="fg2"><label>Ville</label><input type="text" name="ville" value="<?= $old['ville']??''?>" placeholder="Votre ville"></div>
</div>
<div class="fg2"><label>Téléphone</label><input type="tel" name="telephone" value="<?= $old['telephone']??''?>" placeholder="+223 XX XX XX XX"></div>

<div class="cbwrap" style="margin:14px 0">
<input type="checkbox" id="cgu" name="cgu" value="1" <?= !empty($_POST['cgu'])?'checked':''?>>
<label for="cgu">J'accepte les <a href="#">CGU</a> et la <a href="#">politique de confidentialité</a> <span class="req">*</span></label>
</div>
<button type="submit" class="btn btn-prim btn-full btn-lg">Créer mon compte →</button>
</form>
<div class="div-gold"></div>
<div style="text-align:center;font-size:.84rem;color:var(--text3)">Déjà inscrit ? <a href="connexion.php" style="color:var(--gold);font-weight:600">Se connecter</a></div>
</div></div>
</div></div>
<script src="js/main.js"></script></body></html>
