<?php
/* includes/navbar.php — barre de navigation globale
   ROOT doit être défini avant l'include : '' pour racine, '../' pour sous-dossiers */
$_msgs   = estConnecte() ? nbMsgNonLus()      : 0;
$_notifs = estConnecte() ? nbNotifsNonLues()  : 0;
$_total  = $_msgs + $_notifs;
$_avUrl  = estConnecte() ? avatarUrl($_SESSION['user_avatar'] ?? '') : '';
$_ini    = estConnecte() ? initiales($_SESSION['user_prenom'] ?? '?', $_SESSION['user_nom_famille'] ?? '?') : '';
?>
<nav class="nav">
  <a href="<?= ROOT ?>index.php" class="nav-logo">📢 <?= SITE_NAME ?></a>

  <form action="<?= ROOT ?>annonces/index.php" method="GET" class="nav-search">
    <input type="text" name="q" placeholder="Rechercher une annonce…" value="<?= clean($_GET['q'] ?? '') ?>">
    <button type="submit">🔍</button>
  </form>

  <div class="nav-right">
    <?php if (estConnecte()): ?>

      <!-- Notifications -->
      <a href="<?= ROOT ?>notifications.php" class="nav-icon" title="Notifications">
        🔔
        <?php if ($_notifs > 0): ?>
          <span class="badge-dot" id="notifDot"><?= $_notifs ?></span>
        <?php endif; ?>
      </a>

      <!-- Messages -->
      <a href="<?= ROOT ?>messages/index.php" class="nav-icon" title="Messages">
        ✉️
        <span class="badge-dot" id="msgDot" style="display:<?= $_msgs > 0 ? 'flex' : 'none' ?>">
          <?= $_msgs > 0 ? $_msgs : '' ?>
        </span>
      </a>

      <!-- Déposer -->
      <a href="<?= ROOT ?>annonces/creer.php" class="btn-deposit">
        <strong>+</strong> Déposer
      </a>

      <!-- Avatar dropdown -->
      <div class="nav-av-wrap" id="navAvWrap">
        <div class="nav-av">
          <?php if ($_avUrl): ?><img src="<?= $_avUrl ?>" alt=""><?php else: ?><?= $_ini ?><?php endif; ?>
        </div>
        <div class="nav-dropdown" id="navDrop">
          <div class="nav-drop-head">
            <div class="nav-drop-name"><?= clean($_SESSION['user_prenom'] ?? '') ?> <?= clean($_SESSION['user_nom_famille'] ?? '') ?></div>
            <div class="nav-drop-email"><?= clean($_SESSION['user_email'] ?? '') ?></div>
          </div>
          <a href="<?= ROOT ?>mon-compte.php">👤 Mon profil</a>
          <a href="<?= ROOT ?>annonces/mes-annonces.php">📋 Mes annonces</a>
          <a href="<?= ROOT ?>annonces/favoris.php">❤️ Mes favoris</a>
          <a href="<?= ROOT ?>messages/index.php">
            ✉️ Messages
            <?php if ($_msgs > 0): ?><span class="nav-drop-badge"><?= $_msgs ?></span><?php endif; ?>
          </a>
          <a href="<?= ROOT ?>notifications.php">
            🔔 Notifications
            <?php if ($_notifs > 0): ?><span class="nav-drop-badge"><?= $_notifs ?></span><?php endif; ?>
          </a>
          <?php if (estAdmin()): ?>
            <div class="sep"></div>
            <a href="<?= ROOT ?>admin/index.php" style="color:var(--gold)">⚙️ Administration</a>
          <?php endif; ?>
          <div class="sep"></div>
          <a href="<?= ROOT ?>logout.php" style="color:var(--red)">🚪 Déconnexion</a>
        </div>
      </div>

    <?php else: ?>
      <a href="<?= ROOT ?>connexion.php" class="btn-login-nav">Se connecter</a>
      <a href="<?= ROOT ?>annonces/creer.php" class="btn-deposit"><strong>+</strong> Déposer</a>
    <?php endif; ?>

    <button class="burger" onclick="document.body.classList.toggle('menu-open')" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>
