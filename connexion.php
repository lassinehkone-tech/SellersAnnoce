<?php /* connexion.php */
define('ROOT','');
require_once __DIR__.'/includes/config.php';
if (estConnecte()) redirect('index.php');
$errors = []; $back = clean($_GET['back'] ?? 'index.php');
if ($_SERVER['REQUEST_METHOD']==='POST' && verifierCSRF($_POST['csrf_token']??'')) {
  $email = clean($_POST['email']??''); $pwd = $_POST['mot_de_passe']??'';
  if (!$email || !$pwd) { $errors[]='Tous les champs sont requis.'; }
  else {
    $st = getDB()->prepare("SELECT * FROM utilisateurs WHERE email=:e LIMIT 1");
    $st->execute([':e'=>$email]); $u=$st->fetch();
    if (!$u || !password_verify($pwd,$u['mot_de_passe'])) { $errors[]='Email ou mot de passe incorrect.'; }
    elseif (!$u['statut']) { $errors[]='Votre compte a été suspendu.'; }
    else {
      session_regenerate_id(true);
      $_SESSION['user_id']          = $u['id'];
      $_SESSION['user_email']       = $u['email'];
      $_SESSION['user_nom']         = $u['prenom'].' '.$u['nom'];
      $_SESSION['user_prenom']      = $u['prenom'];
      $_SESSION['user_nom_famille'] = $u['nom'];
      $_SESSION['user_role']        = $u['role'];
      $_SESSION['user_avatar']      = $u['avatar'];
      getDB()->prepare("UPDATE utilisateurs SET derniere_connexion=NOW() WHERE id=:id")->execute([':id'=>$u['id']]);
      getDB()->prepare("INSERT INTO sessions_log(user_id,ip,user_agent) VALUES(:u,:i,:ua)")->execute([':u'=>$u['id'],':i'=>$_SERVER['REMOTE_ADDR'],':ua'=>substr($_SERVER['HTTP_USER_AGENT']??'',0,255)]);
      redirect($back ?: 'index.php');
    }
  }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Connexion — <?= SITE_NAME ?></title><link rel="stylesheet" href="css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include 'includes/navbar.php'; ?>
<div class="page"><div class="wrap-xs" style="padding:48px 20px">
<?php if(isset($_GET['msg'])&&$_GET['msg']==='non_connecte'):?><div class="alert alert-info">ℹ️ Connectez-vous pour accéder à cette page.</div><?php endif;?>
<div class="form-card">
<div style="padding:28px 28px 0;text-align:center">
  <div style="font-size:2.2rem;margin-bottom:10px">📢</div>
  <h1 style="font-family:var(--fh);font-size:1.7rem;margin-bottom:6px">Bon retour !</h1>
  <p style="color:var(--text3);font-size:.86rem;margin-bottom:6px">Connectez-vous à votre espace <?= SITE_NAME ?></p>
</div>
<div style="padding:20px 28px 30px">
<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors)?></div><?php endif;?>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<div class="fg2"><label>Email <span class="req">*</span></label><input type="email" name="email" value="<?= clean($_POST['email']??'')?>" placeholder="votre@email.com" autocomplete="email" required></div>
<div class="fg2"><label>Mot de passe <span class="req">*</span></label><div class="eye-wrap"><input type="password" name="mot_de_passe" placeholder="Votre mot de passe" autocomplete="current-password" required><button type="button" class="eye-btn">👁️</button></div></div>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:.8rem">
<label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox" name="remember" style="accent-color:var(--gold)"> Se souvenir de moi</label>
<a href="oubli-mdp.php" style="color:var(--gold)">Mot de passe oublié ?</a>
</div>
<button type="submit" class="btn btn-prim btn-full btn-lg">Se connecter →</button>
</form>
<div class="div-gold"></div>
<div style="text-align:center;font-size:.84rem;color:var(--text3)">
Pas encore de compte ? <a href="inscription.php" style="color:var(--gold);font-weight:600">Créer un compte</a>
</div>
<div class="alert alert-info" style="margin-top:16px;font-size:.76rem">
🧪 <strong>Compte test :</strong> marie@test.com · Test1234!<br>
⚙️ <strong>Admin :</strong> admin@annoncepro.com · Admin1234!
</div>
</div></div>
</div></div>
<script src="js/main.js"></script></body></html>
