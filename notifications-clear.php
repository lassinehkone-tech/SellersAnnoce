<?php /* notifications-clear.php */
define('ROOT','');
require_once __DIR__.'/includes/config.php';
requiertConnexion();
if(verifierCSRF($_POST['csrf_token']??'')){
  getDB()->prepare("DELETE FROM notifications WHERE user_id=:u")->execute([':u'=>$_SESSION['user_id']]);
}
redirect('notifications.php');
