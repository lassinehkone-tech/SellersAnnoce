<?php
// messages/poll.php — Polling AJAX nouveaux messages
define('ROOT','../');
require_once __DIR__.'/../includes/config.php';

header('Content-Type: application/json');
if (!estConnecte()) { echo json_encode(['messages'=>[],'unread'=>0]); exit; }

$uid    = (int)$_SESSION['user_id'];
$convId = trim($_GET['conv_id'] ?? '');
$lastId = (int)($_GET['last'] ?? 0);

if (!$convId) { echo json_encode(['messages'=>[],'unread'=>0]); exit; }

$db = getDB();

// Récupérer les nouveaux messages
$stmt = $db->prepare("SELECT m.*,u.prenom,u.nom AS unom,u.avatar
  FROM messages m JOIN utilisateurs u ON u.id=m.expediteur
  WHERE m.conversation_id=:c AND m.id>:last AND m.expediteur!=:uid
  ORDER BY m.cree_le ASC");
$stmt->execute([':c'=>$convId,':last'=>$lastId,':uid'=>$uid]);
$rows = $stmt->fetchAll();

// Marquer comme lus
if (!empty($rows)) {
  $db->prepare("UPDATE messages SET lu=1 WHERE conversation_id=:c AND destinataire=:u AND lu=0")
     ->execute([':c'=>$convId,':u'=>$uid]);
}

$msgs = [];
foreach ($rows as $m) {
  $msgs[] = [
    'id'       => (int)$m['id'],
    'contenu'  => $m['contenu'],
    'expediteur'=> (int)$m['expediteur'],
    'cree_le'  => $m['cree_le'],
    'heure'    => date('H:i', strtotime($m['cree_le'])),
    'avatar'   => avatarUrl($m['avatar']),
    'initiales'=> initiales($m['prenom'], $m['unom']),
  ];
}

// Compteur messages non lus (toutes convs)
$unread = nbMsgNonLus();

echo json_encode(['messages' => $msgs, 'unread' => $unread]);
