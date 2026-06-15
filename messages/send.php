<?php
// messages/send.php — Endpoint AJAX envoi de message
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';

header('Content-Type: application/json');

if (!estConnecte()) { echo json_encode(['ok'=>false,'err'=>'Non connecté']); exit; }
if (!verifierCSRF($_POST['csrf_token']??'')) { echo json_encode(['ok'=>false,'err'=>'CSRF invalide']); exit; }

$uid     = (int)$_SESSION['user_id'];
$destId  = (int)($_POST['dest']       ?? 0);
$annId   = (int)($_POST['annonce_id'] ?? 0);
$convId  = trim($_POST['conv_id']     ?? '');
$contenu = trim($_POST['contenu']     ?? '');

if (!$destId || !$contenu || $destId === $uid) {
  echo json_encode(['ok'=>false,'err'=>'Données invalides']); exit;
}

// Vérifier que le destinataire existe
$db   = getDB();
$dest = $db->prepare("SELECT id,prenom,nom,avatar FROM utilisateurs WHERE id=:id AND statut=1");
$dest->execute([':id'=>$destId]); $dest=$dest->fetch();
if (!$dest) { echo json_encode(['ok'=>false,'err'=>'Destinataire introuvable']); exit; }

// Calcul du conversation_id si absent
if (!$convId) $convId = convId($annId, $uid, $destId);

// Limiter la longueur
$contenu = mb_substr($contenu, 0, 2000);

// Insérer le message
$db->prepare("INSERT INTO messages (conversation_id,annonce_id,expediteur,destinataire,contenu)
              VALUES (:c,:a,:e,:d,:cont)")
   ->execute([':c'=>$convId,':a'=>$annId?:null,':e'=>$uid,':d'=>$destId,':cont'=>$contenu]);

$msgId = (int)$db->lastInsertId();

// Créer une notification pour le destinataire
$annTitre = '';
if ($annId) {
  $sa = $db->prepare("SELECT titre FROM annonces WHERE id=:id");
  $sa->execute([':id'=>$annId]); $row=$sa->fetch();
  $annTitre = $row['titre'] ?? '';
}

$notifTitre = 'Nouveau message de '.$_SESSION['user_prenom']??'';
$notifCorps = $annTitre ? "À propos de : $annTitre" : '';
$notifLien  = "messages/chat.php?conv=$convId&dest=$uid" . ($annId ? "&ann=$annId" : '');
notifier($destId, 'message_recu', $notifTitre, $notifCorps, $notifLien);

// Retourner les données du message pour affichage immédiat
$myAv  = avatarUrl($_SESSION['user_avatar'] ?? '');
$myIni = initiales($_SESSION['user_prenom']??'?', $_SESSION['user_nom_famille']??'?');

echo json_encode([
  'ok'  => true,
  'msg' => [
    'id'       => $msgId,
    'contenu'  => $contenu,
    'expediteur'=> $uid,
    'cree_le'  => date('Y-m-d H:i:s'),
    'heure'    => date('H:i'),
    'avatar'   => $myAv,
    'initiales'=> $myIni,
  ]
]);
