<?php
// ================================================================
//  includes/config.php — AnnoncePro v2
// ================================================================
define('DB_HOST',    'localhost');
define('DB_NAME',    'annonce');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
define('SITE_NAME',  'BuySell');
define('BASE_URL',   'http://localhost/annonce_project');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

function getDB(): PDO {
    static $pdo = null;
    if (!$pdo) {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET),
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES=>false]
            );
        } catch (PDOException $e) {
            die('<p style="color:red;font-family:mono">DB Error: '.htmlspecialchars($e->getMessage()).'</p>');
        }
    }
    return $pdo;
}

if (session_status()===PHP_SESSION_NONE)
    session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true]);
if (empty($_SESSION['csrf_token']))
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

/* ── Sécurité & session ───────────────────────────────────── */
function clean(string $v): string { return htmlspecialchars(strip_tags(trim($v)),ENT_QUOTES,'UTF-8'); }
function redirect(string $u): never { header('Location: '.$u); exit; }
function estConnecte(): bool { return !empty($_SESSION['user_id']); }
function estAdmin(): bool    { return ($_SESSION['user_role']??'') === 'admin'; }
function estModo(): bool     { return in_array($_SESSION['user_role']??'',['admin','moderateur']); }
function verifierCSRF(string $t): bool { return hash_equals($_SESSION['csrf_token']??'',$t); }

function requiertConnexion(): void {
    if (!estConnecte()) {
        $back = urlencode($_SERVER['REQUEST_URI']??'');
        redirect(ROOT.'connexion.php?back='.$back);
    }
}
function requiertAdmin(): void { requiertConnexion(); if (!estAdmin()) redirect(ROOT.'index.php'); }

/* ── Formatage ─────────────────────────────────────────────── */
function slugify(string $t): string {
    $t = mb_strtolower($t,'UTF-8');
    $t = strtr($t,['à'=>'a','â'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i',
                    'ô'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','æ'=>'ae','ñ'=>'n']);
    $t = preg_replace('/[^a-z0-9\s-]/','', $t);
    $t = preg_replace('/[\s-]+/','-',trim($t));
    return substr($t,0,150);
}

function formatPrix(mixed $p, string $type, bool $html=true): string {
    if ($type==='gratuit') return $html ? '<span class="tag-gratuit">Gratuit</span>' : 'Gratuit';
    if ($type==='echange') return $html ? '<span class="tag-echange">Échange</span>' : 'Échange';
    if ($p===null) return '—';
    $f = number_format((float)$p,0,',',' ').' FCFA';
    if ($type==='negociable') $f .= $html ? ' <span class="neg">Nég.</span>' : ' (Nég.)';
    return $f;
}

function tempsRelatif(string $d): string {
    $s = time()-strtotime($d);
    if ($s < 60)      return "à l'instant";
    if ($s < 3600)    return 'il y a '.floor($s/60).'min';
    if ($s < 86400)   return 'il y a '.floor($s/3600).'h';
    if ($s < 604800)  return 'il y a '.floor($s/86400).'j';
    return date('d/m/Y',strtotime($d));
}

function initiales(string $p, string $n): string {
    return strtoupper(mb_substr($p,0,1).mb_substr($n,0,1));
}

function avatarUrl(?string $a, string $size='md'): string {
    if ($a && file_exists(UPLOAD_DIR.'avatars/'.$a))
        return UPLOAD_URL.'avatars/'.rawurlencode($a);
    return '';
}

function imageAnnonce(?string $img): string {
    if ($img && file_exists(UPLOAD_DIR.'annonces/'.$img))
        return UPLOAD_URL.'annonces/'.rawurlencode($img);
    return '';
}

/* ── Upload ─────────────────────────────────────────────────── */
function uploadImage(array $file, string $dest): string|false {
    $ok = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'],$ok))   return false;
    if ($file['size']>5*1024*1024)      return false;
    $ext  = strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    $name = bin2hex(random_bytes(16)).'.'.$ext;
    if (!is_dir($dest)) mkdir($dest,0775,true);
    return move_uploaded_file($file['tmp_name'],$dest.$name) ? $name : false;
}

/* ── Compteurs ──────────────────────────────────────────────── */
function nbMsgNonLus(): int {
    if (!estConnecte()) return 0;
    static $n = null;
    if ($n === null) {
        $s = getDB()->prepare("SELECT COUNT(*) FROM messages WHERE destinataire=:u AND lu=0");
        $s->execute([':u'=>$_SESSION['user_id']]);
        $n = (int)$s->fetchColumn();
    }
    return $n;
}

function nbNotifsNonLues(): int {
    if (!estConnecte()) return 0;
    static $n = null;
    if ($n === null) {
        $s = getDB()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=:u AND lu=0");
        $s->execute([':u'=>$_SESSION['user_id']]);
        $n = (int)$s->fetchColumn();
    }
    return $n;
}

/* ── Conversation ID ────────────────────────────────────────── */
function convId(int $annId, int $u1, int $u2): string {
    $min = min($u1,$u2); $max = max($u1,$u2);
    return sha1($annId.'_'.$min.'_'.$max);
}

/* ── Créer une notification ─────────────────────────────────── */
function notifier(int $userId, string $type, string $titre, string $corps='', string $lien=''): void {
    if ($userId === (int)($_SESSION['user_id']??0)) return; // pas de notif à soi-même
    getDB()->prepare("INSERT INTO notifications (user_id,type,titre,corps,lien) VALUES(:u,:t,:ti,:c,:l)")
           ->execute([':u'=>$userId,':t'=>$type,':ti'=>$titre,':c'=>$corps,':l'=>$lien]);
}

/* ── ROOT path helper (adapté selon la profondeur) ─────────── */
if (!defined('ROOT')) define('ROOT', '');  // pages à la racine définissent ROOT avant l'include
