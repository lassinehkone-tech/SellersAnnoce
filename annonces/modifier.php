<?php /* modifier.php */
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';
requiertConnexion();
$db=$getDB=getDB(); $uid=(int)$_SESSION['user_id'];
$id=(int)($_GET['id']??0);
$stmt=$db->prepare("SELECT a.*,c.nom cnom FROM annonces a JOIN categories c ON c.id=a.categorie_id WHERE a.id=:id AND a.user_id=:u AND a.statut!='supprimee'");
$stmt->execute([':id'=>$id,':u'=>$uid]); $a=$stmt->fetch();
if(!$a) redirect('mes-annonces.php');
$cats=$db->query("SELECT * FROM categories WHERE actif=1 ORDER BY ordre")->fetchAll();
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'&&verifierCSRF($_POST['csrf_token']??'')){
  $titre=clean($_POST['titre']??''); $catId=(int)($_POST['categorie']??0);
  $desc=clean($_POST['description']??''); $prix=$_POST['prix']===''?null:(int)$_POST['prix'];
  $prixType=clean($_POST['prix_type']??'fixe'); $loc=clean($_POST['localisation']??''); $etat=clean($_POST['etat']??'');
  if(!$titre)$errors[]='Titre requis.'; if(!$catId)$errors[]='Catégorie requise.'; if(strlen($desc)<20)$errors[]='Description trop courte.';
  if(empty($errors)){
    $imgName=$a['image_principale'];
    if(isset($_FILES['image'])&&$_FILES['image']['error']===0){
      $new=uploadImage($_FILES['image'],UPLOAD_DIR.'annonces/');
      if($new){if($imgName)@unlink(UPLOAD_DIR.'annonces/'.$imgName);$imgName=$new;}
    }
    $db->prepare("UPDATE annonces SET categorie_id=:c,titre=:t,description=:d,prix=:p,prix_type=:pt,localisation=:l,etat=:e,image_principale=:img,statut='en_attente' WHERE id=:id")
       ->execute([':c'=>$catId,':t'=>$titre,':d'=>$desc,':p'=>($prixType==='gratuit'||$prixType==='echange')?null:$prix,':pt'=>$prixType,':l'=>$loc,':e'=>$etat?:null,':img'=>$imgName,':id'=>$id]);
    redirect("detail.php?id=$id&updated=1");
  }
}
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Modifier l'annonce — <?= SITE_NAME ?></title><link rel="stylesheet" href="../css/style.css"></head>
<body><div class="bfx"></div><div class="bgrid"></div><?php include '../includes/navbar.php'; ?>
<div class="page"><div class="wrap-sm" style="padding:28px 20px 56px">
<div class="sec-head" style="margin-bottom:20px"><h1 style="font-family:var(--fh);font-size:1.6rem">✏️ Modifier l'annonce</h1><a href="mes-annonces.php" class="btn btn-ghost btn-sm">← Retour</a></div>
<?php if(!empty($errors)):?><div class="alert alert-err">⚠️ <?= implode('<br>',$errors) ?></div><?php endif;?>
<div class="form-card"><form method="POST" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']?>">
<div style="padding:26px 28px">
<div class="form-sec">📋 Informations</div>
<div class="fg2"><label>Titre <span class="req">*</span></label><input type="text" name="titre" value="<?= clean($a['titre'])?>" required data-max="150"></div>
<div class="frow">
<div class="fg2"><label>Catégorie <span class="req">*</span></label><select name="categorie" required><option value="">— Choisir —</option><?php foreach($cats as $c):?><option value="<?= $c['id']?>" <?= $a['categorie_id']==$c['id']?'selected':''?>><?= $c['icone']?> <?= clean($c['nom'])?></option><?php endforeach;?></select></div>
<div class="fg2"><label>État</label><select name="etat"><option value="">— Non concerné —</option><?php foreach(['neuf'=>'✨ Neuf','tres_bon'=>'👍 Très bon','bon'=>'✔ Bon','passable'=>'⚠ Passable','pour_pieces'=>'🔧 Pour pièces'] as $v=>$l):?><option value="<?= $v?>" <?= $a['etat']===$v?'selected':''?>><?= $l?></option><?php endforeach;?></select></div>
</div>
<div class="fg2"><label>Description <span class="req">*</span></label><textarea name="description" rows="5" required data-max="3000"><?= clean($a['description'])?></textarea></div>
<div class="form-sec">💰 Prix</div>
<div class="fg2"><label>Type</label><div class="radio-group"><?php foreach(['fixe'=>'Fixe','negociable'=>'Nég.','gratuit'=>'Gratuit','echange'=>'Échange'] as $v=>$l):?><div class="rp"><input type="radio" id="pt_<?= $v?>" name="prix_type" value="<?= $v?>" <?= $a['prix_type']===$v?'checked':''?>><label for="pt_<?= $v?>"><?= $l?></label></div><?php endforeach;?></div></div>
<div class="fg2" id="prix-field" <?= in_array($a['prix_type'],['gratuit','echange'])?'style="display:none"':''?>><label>Prix (FCFA)</label><input type="number" name="prix" value="<?= $a['prix']?>" min="0"></div>
<div class="form-sec">📍 Localisation</div>
<div class="fg2"><label>Ville / Quartier</label><input type="text" name="localisation" value="<?= clean($a['localisation']??'')?>"></div>
<div class="form-sec">📷 Photo</div>
<?php if($a['image_principale']):?><img src="../uploads/annonces/<?= clean($a['image_principale'])?>" style="height:80px;border-radius:var(--rs);object-fit:cover;margin-bottom:10px"><br><?php endif;?>
<div class="dropzone" onclick="this.querySelector('input').click()"><div class="dz-ico">🖼️</div><p>Changer la photo (optionnel)</p><input type="file" name="image" accept="image/*" class="dz-input"></div>
<div class="img-previews"></div>
<div class="div"></div>
<div style="display:flex;gap:10px"><button type="submit" class="btn btn-prim">💾 Sauvegarder</button><a href="detail.php?id=<?= $id?>" class="btn btn-ghost">Annuler</a></div>
</div></form></div>
</div></div>
<script>
document.querySelectorAll('[name="prix_type"]').forEach(r=>{r.addEventListener('change',()=>{document.getElementById('prix-field').style.display=['gratuit','echange'].includes(r.value)?'none':'flex';});});
</script>
<script src="../js/main.js"></script></body></html>
