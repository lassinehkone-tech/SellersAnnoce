<?php
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertAdmin();
$db=getDB();
$errors=[]; $success='';

if($_SERVER['REQUEST_METHOD']==='POST' && verifierCSRF($_POST['csrf_token']??'')){
  $action=clean($_POST['action']??'');
  if($action==='add'){
    $nom=clean($_POST['nom']??''); $icone=clean($_POST['icone']??'📦'); $desc=clean($_POST['description']??'');
    $slug=slugify($nom);
    if($nom && $slug){
      try{$db->prepare("INSERT INTO categories(nom,slug,icone,description) VALUES(:n,:s,:i,:d)")->execute([':n'=>$nom,':s'=>$slug,':i'=>$icone,':d'=>$desc]); $success='Catégorie ajoutée.';}
      catch(Exception $e){$errors[]='Slug déjà utilisé.';}
    }else $errors[]='Nom requis.';
  }
  if($action==='toggle'){
    $id=(int)($_POST['id']??0);
    $db->prepare("UPDATE categories SET actif=1-actif WHERE id=:id")->execute([':id'=>$id]); $success='Mis à jour.';
  }
  if($action==='delete'){
    $id=(int)($_POST['id']??0);
    $chk=$db->prepare("SELECT COUNT(*) FROM annonces WHERE categorie_id=:id AND statut!='supprimee'"); $chk->execute([':id'=>$id]);
    if($chk->fetchColumn()>0) $errors[]='Impossible : des annonces utilisent cette catégorie.';
    else { $db->prepare("DELETE FROM categories WHERE id=:id")->execute([':id'=>$id]); $success='Catégorie supprimée.'; }
  }
}

$cats=$db->query("SELECT c.*,(SELECT COUNT(*) FROM annonces WHERE categorie_id=c.id AND statut='publiee') nb FROM categories c ORDER BY c.ordre,c.id")->fetchAll();
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Catégories — <?= SITE_NAME ?> Admin</title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div>
<div class="adm-layout">
<aside class="adm-side">
<div class="adm-logo">⚙️ <?= SITE_NAME ?> Admin</div>
<nav class="adm-nav">
<div class="adm-nav-sec">Tableau de bord</div><a href="index.php">📊 Vue d'ensemble</a>
<div class="adm-nav-sec">Contenu</div><a href="annonces.php">📢 Annonces</a><a href="categories.php" class="on">📂 Catégories</a>
<div class="adm-nav-sec">Utilisateurs</div><a href="utilisateurs.php">👥 Utilisateurs</a><a href="messages.php">✉️ Messages</a><a href="signalements.php">🚩 Signalements</a>
<div class="adm-nav-sec">Paramètres</div><a href="../index.php">🌐 Voir le site</a><a href="../logout.php" style="color:var(--red)">🚪 Déconnexion</a>
</nav></aside>
<div class="adm-main">
<div class="adm-topbar"><div class="adm-topbar-title">📂 Gestion des catégories</div></div>
<div class="adm-content">
<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors)?></div><?php endif;?>
<?php if($success):?><div class="alert alert-ok">✅ <?= $success?></div><?php endif;?>

<!-- Ajouter catégorie -->
<div class="adm-tbl-card" style="margin-bottom:20px">
<div class="adm-tbl-head"><h2>➕ Ajouter une catégorie</h2></div>
<div style="padding:18px">
<form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<input type="hidden" name="action" value="add">
<div class="fg" style="min-width:60px;max-width:80px"><label>Icône</label><input type="text" name="icone" value="📦" style="text-align:center"></div>
<div class="fg" style="flex:2;min-width:140px"><label>Nom <span class="req">*</span></label><input type="text" name="nom" placeholder="Ex : Alimentation" required></div>
<div class="fg" style="flex:3;min-width:200px"><label>Description</label><input type="text" name="description" placeholder="Courte description"></div>
<button type="submit" class="btn btn-prim btn-sm">➕ Ajouter</button>
</form>
</div></div>

<!-- Liste catégories -->
<div class="adm-tbl-card">
<div class="adm-tbl-head"><h2>Catégories (<?= count($cats)?>)</h2></div>
<table class="adm-table">
<thead><tr><th>Icône</th><th>Nom</th><th>Slug</th><th>Description</th><th>Annonces</th><th>Statut</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach($cats as $c):?>
<tr>
<td style="font-size:1.5rem;text-align:center"><?= $c['icone']?></td>
<td style="font-weight:600;font-size:.84rem"><?= clean($c['nom'])?></td>
<td style="font-size:.74rem;color:var(--text3)"><?= clean($c['slug'])?></td>
<td style="font-size:.78rem;color:var(--text2)"><?= clean($c['description']??'')?></td>
<td style="font-size:.8rem">📢 <?= $c['nb']?></td>
<td><span class="tag <?= $c['actif']?'tag-publiee':'tag-brouillon'?>"><?= $c['actif']?'Actif':'Inactif'?></span></td>
<td>
<div style="display:flex;gap:5px">
<form method="POST" style="display:inline"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $c['id']?>"><button type="submit" class="btn btn-out btn-xs"><?= $c['actif']?'⏸ Désactiver':'▶ Activer'?></button></form>
<form method="POST" style="display:inline"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id']?>"><button type="submit" class="btn btn-red btn-xs" onclick="return confirm('Supprimer cette catégorie ?')">🗑</button></form>
</div>
</td>
</tr>
<?php endforeach;?>
</tbody></table>
</div>
</div></div></div>
<script src="../js/main.js"></script></body></html>
