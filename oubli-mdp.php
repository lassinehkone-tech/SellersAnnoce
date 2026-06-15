<?php /* oubli-mdp.php */
define('ROOT','');
require_once __DIR__.'/includes/config.php';
if(estConnecte()) redirect('index.php');
$success=''; $errors=[];
if($_SERVER['REQUEST_METHOD']==='POST' && verifierCSRF($_POST['csrf_token']??'')){
  $email=clean($_POST['email']??'');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Email invalide.';
  else {
    $st=getDB()->prepare("SELECT id FROM utilisateurs WHERE email=:e"); $st->execute([':e'=>$email]);
    $u=$st->fetch();
    if($u){
      $token=bin2hex(random_bytes(32));
      getDB()->prepare("UPDATE utilisateurs SET token_validation=:t WHERE id=:id")->execute([':t'=>$token,':id'=>$u['id']]);
    }
    $success='Si cet email existe, un lien de réinitialisation vous a été envoyé.';
  }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Mot de passe oublié — <?= SITE_NAME ?></title><link rel="stylesheet" href="css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include 'includes/navbar.php'; ?>
<div class="page"><div class="wrap-xs" style="padding:52px 20px">
<div class="form-card"><div style="padding:28px">
<h1 style="font-family:var(--fh);font-size:1.5rem;margin-bottom:6px;text-align:center">🔑 Mot de passe oublié</h1>
<p style="color:var(--text3);font-size:.84rem;text-align:center;margin-bottom:20px">Entrez votre email pour recevoir un lien de réinitialisation.</p>
<?php if($success):?><div class="alert alert-ok">✅ <?= $success?></div><?php endif;?>
<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors)?></div><?php endif;?>
<?php if(!$success):?>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<div class="fg2"><label>Email <span class="req">*</span></label><input type="email" name="email" placeholder="votre@email.com" required></div>
<button type="submit" class="btn btn-prim btn-full">Envoyer le lien →</button>
</form>
<?php endif;?>
<div style="text-align:center;margin-top:16px;font-size:.82rem"><a href="connexion.php" style="color:var(--gold)">← Retour à la connexion</a></div>
</div></div>
</div></div>
<script src="js/main.js"></script></body></html>
