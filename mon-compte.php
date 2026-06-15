<?php
define('ROOT','');
require_once __DIR__.'/includes/config.php';
requiertConnexion();
$db=$getDB=getDB(); $uid=(int)$_SESSION['user_id'];
$tab=clean($_GET['tab']??'profil');

$user=$db->prepare("SELECT * FROM utilisateurs WHERE id=:id");
$user->execute([':id'=>$uid]); $user=$user->fetch();

$errors=[]; $success='';
if($_SERVER['REQUEST_METHOD']==='POST'&&verifierCSRF($_POST['csrf_token']??'')){
  $action=clean($_POST['action']??'');

  if($action==='update_profil'){
    $nom=clean($_POST['nom']??''); $prenom=clean($_POST['prenom']??'');
    $tel=clean($_POST['telephone']??''); $pays=clean($_POST['pays']??'');
    $ville=clean($_POST['ville']??''); $bio=clean($_POST['bio']??'');
    $genre=clean($_POST['genre']??'');
    if(!$nom||!$prenom)$errors[]='Nom et prénom requis.';
    if(empty($errors)){
      $db->prepare("UPDATE utilisateurs SET nom=:n,prenom=:p,telephone=:t,pays=:pa,ville=:v,bio=:b,genre=:g WHERE id=:id")
         ->execute([':n'=>$nom,':p'=>$prenom,':t'=>$tel,':pa'=>$pays,':v'=>$ville,':b'=>$bio,':g'=>$genre,':id'=>$uid]);
      $_SESSION['user_nom']=$prenom.' '.$nom;
      $_SESSION['user_prenom']=$prenom;
      $_SESSION['user_nom_famille']=$nom;
      $user['nom']=$nom;$user['prenom']=$prenom;$user['ville']=$ville;$user['bio']=$bio;
      $success='✅ Profil mis à jour !';
    }
  }
  if($action==='change_pwd'){
    $old=$_POST['ancien_mdp']??''; $new=$_POST['nouveau_mdp']??''; $cnf=$_POST['confirmer_mdp']??'';
    if(!password_verify($old,$user['mot_de_passe']))$errors[]='Ancien mot de passe incorrect.';
    if(strlen($new)<8)$errors[]='Nouveau mot de passe : min 8 caractères.';
    if($new!==$cnf)$errors[]='Les mots de passe ne correspondent pas.';
    if(empty($errors)){
      $db->prepare("UPDATE utilisateurs SET mot_de_passe=:h WHERE id=:id")->execute([':h'=>password_hash($new,PASSWORD_BCRYPT,['cost'=>12]),':id'=>$uid]);
      $success='✅ Mot de passe modifié !';
    }
  }
  if($action==='update_avatar'&&isset($_FILES['avatar'])&&$_FILES['avatar']['error']===0){
    $name=uploadImage($_FILES['avatar'],UPLOAD_DIR.'avatars/');
    if($name){
      if($user['avatar'])@unlink(UPLOAD_DIR.'avatars/'.$user['avatar']);
      $db->prepare("UPDATE utilisateurs SET avatar=:a WHERE id=:id")->execute([':a'=>$name,':id'=>$uid]);
      $_SESSION['user_avatar']=$name; $user['avatar']=$name;
      $success='✅ Photo de profil mise à jour !';
    }else$errors[]='Image invalide (max 5 Mo, JPG/PNG/WEBP).';
  }
  if($action==='delete_account'){
    if(!password_verify($_POST['confirm_pwd']??'',$user['mot_de_passe']))$errors[]='Mot de passe incorrect.';
    else{$db->prepare("DELETE FROM utilisateurs WHERE id=:id")->execute([':id'=>$uid]);session_destroy();redirect('index.php');}
  }
}

// Statistiques
$stats=$db->prepare("SELECT
  (SELECT COUNT(*) FROM annonces WHERE user_id=:u AND statut='publiee')     AS publiees,
  (SELECT COUNT(*) FROM annonces WHERE user_id=:u2 AND statut='en_attente') AS attente,
  (SELECT COUNT(*) FROM annonces WHERE user_id=:u3 AND statut NOT IN('supprimee')) AS total,
  (SELECT COALESCE(SUM(vues),0) FROM annonces WHERE user_id=:u4 AND statut='publiee') AS vues,
  (SELECT COUNT(*) FROM favoris WHERE user_id=:u5)                           AS favoris,
  (SELECT COUNT(*) FROM messages WHERE destinataire=:u6 AND lu=0)            AS msg_nolus");
$stats->execute([':u'=>$uid,':u2'=>$uid,':u3'=>$uid,':u4'=>$uid,':u5'=>$uid,':u6'=>$uid]);
$stats=$stats->fetch();

// Mes annonces (onglet)
$mesAnns=$db->prepare("SELECT a.*,c.nom cnom,c.icone cico FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.user_id=:u AND a.statut!='supprimee' ORDER BY a.cree_le DESC LIMIT 10");
$mesAnns->execute([':u'=>$uid]); $mesAnns=$mesAnns->fetchAll();

$ini=initiales($user['prenom'],$user['nom']);
$avUrl=avatarUrl($user['avatar']);
$pays_liste=['Mali','France','Sénégal','Côte d\'Ivoire','Burkina Faso','Niger','Guinée','Cameroun','Algérie','Maroc','Autres'];
$genres_liste=['Homme','Femme','Non-binaire','Genre fluide','Agenre','Bigenre','Transgenre','Autre','Je préfère ne pas préciser'];
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="<?= $_SESSION['csrf_token']?>">
<title>Mon compte — <?= SITE_NAME ?></title>
<link rel="stylesheet" href="css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div>
<?php include 'includes/navbar.php'; ?>
<div class="page">
<div class="wrap" style="padding:24px 20px 52px">

<!-- Bannière profil -->
<div class="card" style="margin-bottom:20px;overflow:hidden">
  <div class="prof-banner" style="height:170px">
    <div style="position:absolute;inset:0;background:linear-gradient(135deg,rgba(212,168,67,.2),rgba(90,60,200,.12))"></div>
    <div class="prof-banner-ov"></div>
  </div>
  <div class="prof-info">
    <div class="prof-av-wrap">
      <div class="prof-av">
        <?php if($avUrl):?><img src="<?= $avUrl?>" alt=""><?php else:?><?= $ini?><?php endif;?>
      </div>
    </div>
    <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px">
      <div>
        <div class="prof-name"><?= clean($user['prenom'].' '.$user['nom'])?></div>
        <div class="prof-meta">
          <span>📧 <?= clean($user['email'])?></span>
          <?php if($user['ville']):?><span>📍 <?= clean($user['ville'])?></span><?php endif;?>
          <span>🗓 Membre depuis <?= date('M. Y',strtotime($user['cree_le']))?></span>
          <span class="tag tag-<?= $user['role']==='admin'?'admin':'attente'?>"><?= ucfirst($user['role'])?></span>
        </div>
        <?php if($user['bio']):?><div class="prof-bio"><?= clean($user['bio'])?></div><?php endif;?>
        <div class="prof-stats">
          <div><div class="ps-v"><?= $stats['publiees']?></div><div class="ps-l">Annonces actives</div></div>
          <div><div class="ps-v"><?= $stats['vues']?></div><div class="ps-l">Vues totales</div></div>
          <div><div class="ps-v"><?= $stats['favoris']?></div><div class="ps-l">Favoris</div></div>
          <?php if($stats['msg_nolus']>0):?>
          <div><div class="ps-v" style="color:var(--red)"><?= $stats['msg_nolus']?></div><div class="ps-l">Messages non lus</div></div>
          <?php endif;?>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="annonces/creer.php" class="btn btn-prim btn-sm">+ Nouvelle annonce</a>
        <a href="profil.php?id=<?= $uid?>" class="btn btn-out btn-sm">👁 Mon profil public</a>
      </div>
    </div>
  </div>
  <!-- Tabs -->
  <div style="padding:0 28px" class="prof-tabs">
    <a href="?tab=profil"    class="prof-tab <?= $tab==='profil'?'on':''?>">👤 Profil</a>
    <a href="?tab=annonces"  class="prof-tab <?= $tab==='annonces'?'on':''?>">📋 Mes annonces <span style="font-size:.7rem;color:var(--text3)">(<?= $stats['total']?>)</span></a>
    <a href="?tab=securite"  class="prof-tab <?= $tab==='securite'?'on':''?>">🔐 Sécurité</a>
    <a href="?tab=photo"     class="prof-tab <?= $tab==='photo'?'on':''?>">📷 Photo</a>
    <a href="?tab=supprimer" class="prof-tab <?= $tab==='supprimer'?'on':''?>" style="color:var(--red)">🗑 Supprimer</a>
  </div>
</div>

<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors)?></div><?php endif;?>
<?php if($success):?><div class="alert alert-ok"><?= $success?></div><?php endif;?>

<!-- TAB PROFIL -->
<?php if($tab==='profil'):?>
<div class="card card-pad">
  <div class="form-sec">👤 Informations personnelles</div>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
    <input type="hidden" name="action" value="update_profil">
    <div class="frow">
      <div class="fg2"><label>Prénom <span class="req">*</span></label><input type="text" name="prenom" value="<?= clean($user['prenom'])?>" required></div>
      <div class="fg2"><label>Nom <span class="req">*</span></label><input type="text" name="nom" value="<?= clean($user['nom'])?>" required></div>
    </div>
    <div class="frow">
      <div class="fg2"><label>Genre</label><select name="genre"><option value="">— Sélectionner —</option><?php foreach($genres_liste as $g):?><option value="<?= $g?>" <?= $user['genre']===$g?'selected':''?>><?= $g?></option><?php endforeach;?></select></div>
      <div class="fg2"><label>Année de naissance</label><input type="number" value="<?= $user['annee_naissance']?>" disabled style="opacity:.5;cursor:not-allowed"></div>
    </div>
    <div class="div" style="margin:12px 0"></div>
    <div class="form-sec">📍 Coordonnées</div>
    <div class="frow">
      <div class="fg2"><label>Téléphone</label><input type="tel" name="telephone" value="<?= clean($user['telephone']??'')?>" placeholder="+223 XX XX XX XX"></div>
      <div class="fg2"><label>Pays</label><select name="pays"><option value="">— Sélectionner —</option><?php foreach($pays_liste as $p):?><option value="<?= $p?>" <?= $user['pays']===$p?'selected':''?>><?= $p?></option><?php endforeach;?></select></div>
    </div>
    <div class="fg2"><label>Ville</label><input type="text" name="ville" value="<?= clean($user['ville']??'')?>" placeholder="Votre ville"></div>
    <div class="fg2"><label>Biographie</label><textarea name="bio" placeholder="Présentez-vous en quelques mots…" data-max="300"><?= clean($user['bio']??'')?></textarea></div>
    <button type="submit" class="btn btn-prim">💾 Sauvegarder le profil</button>
  </form>
</div>

<!-- TAB ANNONCES -->
<?php elseif($tab==='annonces'):?>
<div class="card">
<div class="card-head"><h2>Mes annonces (<?= $stats['total']?>)</h2><a href="annonces/creer.php" class="btn btn-prim btn-sm">+ Nouvelle</a></div>
<?php if(empty($mesAnns)):?>
<div class="empty"><div class="empty-ico">📋</div><h2>Aucune annonce</h2><p>Commencez à vendre !</p><a href="annonces/creer.php" class="btn btn-prim">Créer ma première annonce</a></div>
<?php else:?>
<div class="ann-tbl-wrap"><table class="ann-tbl">
<thead><tr><th>Annonce</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Vues</th><th>Date</th><th></th></tr></thead>
<tbody>
<?php foreach($mesAnns as $a):?>
<tr>
<td><div class="tbl-title-wrap"><div class="tbl-thumb"><?php if($a['image_principale']):?><img src="uploads/annonces/<?= clean($a['image_principale'])?>" alt=""><?php else:?><?= $a['cico']?><?php endif;?></div><div class="tbl-title"><?= clean($a['titre'])?></div></div></td>
<td><?= $a['cico']?> <?= clean($a['cnom'])?></td>
<td><?= formatPrix($a['prix'],$a['prix_type'],false)?></td>
<td><span class="tag tag-<?= $a['statut']==='publiee'?'publiee':($a['statut']==='en_attente'?'attente':($a['statut']==='refusee'?'refusee':'brouillon'))?>"><?= ucfirst(str_replace('_',' ',$a['statut']))?></span></td>
<td>👁 <?= $a['vues']?></td>
<td><?= date('d/m/Y',strtotime($a['cree_le']))?></td>
<td><div class="tbl-actions">
<a href="annonces/detail.php?id=<?= $a['id']?>" class="btn btn-ghost btn-xs">👁</a>
<a href="annonces/modifier.php?id=<?= $a['id']?>" class="btn btn-out btn-xs">✏️</a>
<a href="annonces/supprimer.php?id=<?= $a['id']?>" class="btn btn-red btn-xs" data-confirm="Supprimer ?">🗑</a>
</div></td>
</tr>
<?php endforeach;?>
</tbody></table></div>
<div style="padding:12px 18px;border-top:1px solid var(--bdr)"><a href="annonces/mes-annonces.php" class="btn btn-out btn-sm">Voir toutes →</a></div>
<?php endif;?>
</div>

<!-- TAB SECURITE -->
<?php elseif($tab==='securite'):?>
<div class="card card-pad" style="max-width:460px">
<div class="form-sec">🔐 Changer le mot de passe</div>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<input type="hidden" name="action" value="change_pwd">
<div class="fg2"><label>Ancien mot de passe <span class="req">*</span></label><div class="eye-wrap"><input type="password" name="ancien_mdp" required><button type="button" class="eye-btn">👁️</button></div></div>
<div class="fg2"><label>Nouveau mot de passe <span class="req">*</span></label><div class="eye-wrap"><input type="password" id="mot_de_passe" name="nouveau_mdp" required><button type="button" class="eye-btn">👁️</button></div><div class="pwd-bars"><div class="pwd-bar"></div><div class="pwd-bar"></div><div class="pwd-bar"></div><div class="pwd-bar"></div></div><div class="pwd-hint"></div></div>
<div class="fg2"><label>Confirmer <span class="req">*</span></label><div class="eye-wrap"><input type="password" name="confirmer_mdp" required><button type="button" class="eye-btn">👁️</button></div></div>
<button type="submit" class="btn btn-prim">🔑 Modifier le mot de passe</button>
</form>
</div>

<!-- TAB PHOTO -->
<?php elseif($tab==='photo'):?>
<div class="card card-pad">
<div class="form-sec">📷 Photo de profil</div>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<input type="hidden" name="action" value="update_avatar">
<div style="display:flex;align-items:center;gap:16px;margin-bottom:20px">
<div class="av-preview" style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--gold),#b8892c);display:flex;align-items:center;justify-content:center;font-family:var(--fh);font-size:1.8rem;font-weight:700;color:#0d0d10;overflow:hidden;border:2px solid rgba(212,168,67,.3)">
<?php if($avUrl):?><img src="<?= $avUrl?>" alt=""><?php else:?><?= $ini?><?php endif;?></div>
<div><div style="font-weight:600;margin-bottom:3px">Photo actuelle</div><div style="font-size:.78rem;color:var(--text3)">JPG, PNG ou WEBP · Max 5 Mo</div></div>
</div>
<div class="dropzone" onclick="this.querySelector('input').click()">
<div class="dz-ico">📷</div><p>Cliquez ou glissez votre photo ici</p>
<input type="file" name="avatar" accept="image/*" class="dz-input" data-type="avatar">
</div>
<button type="submit" class="btn btn-prim" style="margin-top:14px">📷 Changer la photo</button>
</form>
</div>

<!-- TAB SUPPRIMER -->
<?php elseif($tab==='supprimer'):?>
<div class="card card-pad" style="border-color:rgba(224,90,90,.3)">
<div class="form-sec" style="color:var(--red)">⚠️ Zone dangereuse</div>
<div class="alert alert-warn" style="margin-bottom:20px">⚠️ La suppression de votre compte est <strong>irréversible</strong>. Toutes vos données, annonces et messages seront définitivement effacés.</div>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<input type="hidden" name="action" value="delete_account">
<div class="fg2" style="max-width:360px"><label>Confirmez votre mot de passe <span class="req">*</span></label><input type="password" name="confirm_pwd" required placeholder="Votre mot de passe actuel"></div>
<button type="submit" class="btn btn-red" data-confirm="Êtes-vous VRAIMENT sûr ? Action irréversible.">🗑 Supprimer définitivement mon compte</button>
</form>
</div>
<?php endif;?>

</div>
</div>
<script src="js/main.js"></script></body></html>
