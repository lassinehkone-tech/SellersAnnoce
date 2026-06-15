<?php /* logout.php */
require_once __DIR__.'/includes/config.php';
$_SESSION=[]; if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}
if(isset($_COOKIE['remember_token']))setcookie('remember_token','',time()-3600,'/');
session_destroy(); header('Location: connexion.php?msg=deconnecte'); exit;
