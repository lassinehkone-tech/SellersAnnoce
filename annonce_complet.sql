-- ================================================================
--  annonce_complet.sql  —  AnnoncePro v2 · Script COMPLET
--  Base : annonce
-- ================================================================
CREATE DATABASE IF NOT EXISTS `annonce`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `annonce`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS signalements, messages, notifications, favoris, annonce_images, annonces, categories, sessions_log, utilisateurs;
SET FOREIGN_KEY_CHECKS = 1;

-- ── utilisateurs ────────────────────────────────────────────
CREATE TABLE `utilisateurs` (
  `id`                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `nom`               VARCHAR(80)   NOT NULL,
  `prenom`            VARCHAR(80)   NOT NULL,
  `email`             VARCHAR(180)  NOT NULL,
  `mot_de_passe`      VARCHAR(255)  NOT NULL,
  `sexe`              ENUM('homme','femme','autre') NOT NULL DEFAULT 'autre',
  `genre`             VARCHAR(60)   NOT NULL DEFAULT '',
  `annee_naissance`   YEAR          NOT NULL,
  `telephone`         VARCHAR(20)   DEFAULT NULL,
  `pays`              VARCHAR(80)   DEFAULT NULL,
  `ville`             VARCHAR(80)   DEFAULT NULL,
  `avatar`            VARCHAR(255)  DEFAULT NULL,
  `bio`               TEXT          DEFAULT NULL,
  `statut`            TINYINT(1)    NOT NULL DEFAULT 1 COMMENT '1=actif 0=banni',
  `role`              ENUM('user','moderateur','admin') NOT NULL DEFAULT 'user',
  `email_verifie`     TINYINT(1)    NOT NULL DEFAULT 0,
  `derniere_connexion` DATETIME     DEFAULT NULL,
  `cree_le`           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modifie_le`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_statut_role` (`statut`,`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── sessions_log ────────────────────────────────────────────
CREATE TABLE `sessions_log` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `ip`          VARCHAR(45)  DEFAULT NULL,
  `user_agent`  VARCHAR(255) DEFAULT NULL,
  `connecte_le` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_sl_u` (`user_id`),
  CONSTRAINT `fk_sl_u` FOREIGN KEY (`user_id`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── categories ──────────────────────────────────────────────
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom`         VARCHAR(80)  NOT NULL,
  `slug`        VARCHAR(80)  NOT NULL,
  `icone`       VARCHAR(10)  NOT NULL DEFAULT '📦',
  `description` VARCHAR(255) DEFAULT NULL,
  `actif`       TINYINT(1)   NOT NULL DEFAULT 1,
  `ordre`       TINYINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── annonces ────────────────────────────────────────────────
CREATE TABLE `annonces` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED  NOT NULL,
  `categorie_id`     INT UNSIGNED  NOT NULL,
  `titre`            VARCHAR(150)  NOT NULL,
  `slug`             VARCHAR(180)  NOT NULL,
  `description`      TEXT          NOT NULL,
  `prix`             DECIMAL(12,0) DEFAULT NULL,
  `prix_type`        ENUM('fixe','negociable','gratuit','echange') NOT NULL DEFAULT 'fixe',
  `localisation`     VARCHAR(120)  DEFAULT NULL,
  `etat`             ENUM('neuf','tres_bon','bon','passable','pour_pieces') DEFAULT NULL,
  `statut`           ENUM('brouillon','en_attente','publiee','expiree','refusee','supprimee') NOT NULL DEFAULT 'en_attente',
  `vues`             INT UNSIGNED  NOT NULL DEFAULT 0,
  `image_principale` VARCHAR(255)  DEFAULT NULL,
  `expire_le`        DATE          DEFAULT NULL,
  `cree_le`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `modifie_le`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_slug` (`slug`),
  KEY `fk_ann_u`   (`user_id`),
  KEY `fk_ann_cat` (`categorie_id`),
  KEY `idx_statut` (`statut`),
  KEY `idx_cree`   (`cree_le`),
  CONSTRAINT `fk_ann_u`   FOREIGN KEY (`user_id`)      REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ann_cat` FOREIGN KEY (`categorie_id`) REFERENCES `categories`(`id`)   ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── annonce_images ──────────────────────────────────────────
CREATE TABLE `annonce_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `annonce_id` INT UNSIGNED NOT NULL,
  `fichier`    VARCHAR(255) NOT NULL,
  `principale` TINYINT(1)   NOT NULL DEFAULT 0,
  `ordre`      TINYINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_ai_ann` (`annonce_id`),
  CONSTRAINT `fk_ai_ann` FOREIGN KEY (`annonce_id`) REFERENCES `annonces`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── favoris ─────────────────────────────────────────────────
CREATE TABLE `favoris` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `annonce_id` INT UNSIGNED NOT NULL,
  `cree_le`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fav` (`user_id`,`annonce_id`),
  KEY `fk_fav_ann` (`annonce_id`),
  CONSTRAINT `fk_fav_u`   FOREIGN KEY (`user_id`)    REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_ann` FOREIGN KEY (`annonce_id`) REFERENCES `annonces`(`id`)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── messages (chat) ─────────────────────────────────────────
-- Une conversation est identifiée par (annonce_id, min(exp,dest), max(exp,dest))
CREATE TABLE `messages` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` VARCHAR(64) NOT NULL COMMENT 'sha1 de annonce_id+user1+user2',
  `annonce_id`    INT UNSIGNED DEFAULT NULL,
  `expediteur`    INT UNSIGNED NOT NULL,
  `destinataire`  INT UNSIGNED NOT NULL,
  `contenu`       TEXT         NOT NULL,
  `type`          ENUM('texte','image','systeme') NOT NULL DEFAULT 'texte',
  `lu`            TINYINT(1)   NOT NULL DEFAULT 0,
  `cree_le`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_conv`       (`conversation_id`),
  KEY `fk_msg_ann`     (`annonce_id`),
  KEY `fk_msg_exp`     (`expediteur`),
  KEY `fk_msg_dest`    (`destinataire`),
  KEY `idx_msg_cree`   (`cree_le`),
  CONSTRAINT `fk_msg_ann`  FOREIGN KEY (`annonce_id`)   REFERENCES `annonces`(`id`)      ON DELETE SET NULL,
  CONSTRAINT `fk_msg_exp`  FOREIGN KEY (`expediteur`)   REFERENCES `utilisateurs`(`id`)  ON DELETE CASCADE,
  CONSTRAINT `fk_msg_dest` FOREIGN KEY (`destinataire`) REFERENCES `utilisateurs`(`id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── notifications ───────────────────────────────────────────
CREATE TABLE `notifications` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`  INT UNSIGNED NOT NULL,
  `type`     VARCHAR(40)  NOT NULL COMMENT 'message_recu, annonce_publiee, etc.',
  `titre`    VARCHAR(120) NOT NULL,
  `corps`    VARCHAR(255) DEFAULT NULL,
  `lien`     VARCHAR(255) DEFAULT NULL,
  `lu`       TINYINT(1)   NOT NULL DEFAULT 0,
  `cree_le`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_notif_u` (`user_id`),
  CONSTRAINT `fk_notif_u` FOREIGN KEY (`user_id`) REFERENCES `utilisateurs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── signalements ────────────────────────────────────────────
CREATE TABLE `signalements` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `annonce_id` INT UNSIGNED NOT NULL,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `raison`     VARCHAR(120) NOT NULL,
  `details`    TEXT         DEFAULT NULL,
  `traite`     TINYINT(1)   NOT NULL DEFAULT 0,
  `cree_le`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_sig_ann` (`annonce_id`),
  CONSTRAINT `fk_sig_ann` FOREIGN KEY (`annonce_id`) REFERENCES `annonces`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Données de référence ─────────────────────────────────────
INSERT INTO `categories` (`nom`,`slug`,`icone`,`description`,`ordre`) VALUES
('Immobilier',      'immobilier',    '🏠','Vente et location',1),
('Véhicules',       'vehicules',     '🚗','Voitures, motos, camions',2),
('Électronique',    'electronique',  '💻','Téléphones, ordinateurs, TV',3),
('Emploi',          'emploi',        '💼','Offres d\'emploi',4),
('Services',        'services',      '🔧','Prestations professionnelles',5),
('Mode & Beauté',   'mode-beaute',   '👗','Vêtements, accessoires',6),
('Maison & Jardin', 'maison-jardin', '🛋️','Meubles, déco',7),
('Animaux',         'animaux',       '🐾','Vente et adoption',8),
('Loisirs & Sport', 'loisirs-sport', '⚽','Sport, jeux',9),
('Autres',          'autres',        '🗂️','Tout le reste',10);

-- ── Utilisateurs de test ─────────────────────────────────────
-- Mot de passe commun : Test1234!   Admin : Admin1234!
INSERT INTO `utilisateurs` (`nom`,`prenom`,`email`,`mot_de_passe`,`sexe`,`genre`,`annee_naissance`,`telephone`,`pays`,`ville`,`statut`,`role`,`email_verifie`,`bio`) VALUES
('Dupont','Marie','marie@test.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','femme','Femme',1995,'+22376543210','Mali','Bamako',1,'user',1,'Passionnée de mode et de déco. Je vends régulièrement des articles de qualité.'),
('Koné','Mamadou','mamadou@test.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','homme','Homme',1988,'+22365432109','Mali','Sikasso',1,'user',1,'Mécanicien auto, je vends des pièces et propose des services de réparation.'),
('Traoré','Aminata','aminata@test.com','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','femme','Femme',1992,'+22354321098','Mali','Bamako',1,'user',1,'Enseignante, cours particuliers et matériel scolaire.'),
('Admin','Super','admin@annoncepro.com','$2y$12$LCY0MefVIEc3worY67C0sek6HW/RXqQkdFEb0HBB0DyCsB6xOSQHm','autre','',1990,NULL,'Mali','Bamako',1,'admin',1,NULL);

-- ── Annonces de démonstration ────────────────────────────────
INSERT INTO `annonces` (`user_id`,`categorie_id`,`titre`,`slug`,`description`,`prix`,`prix_type`,`localisation`,`etat`,`statut`,`vues`) VALUES
(1,1,'Appartement F3 à louer — Centre Bamako','appart-f3-centre-bamako','Bel appartement de 3 pièces en plein centre. Cuisine équipée, SdB moderne, parking sécurisé.',250000,'fixe','Bamako, Commune III',NULL,'publiee',142),
(1,2,'Toyota Corolla 2019 climatisée','toyota-corolla-2019','Corolla 2019, 45 000 km, clim, gris métallisé. Carnet de bord. Aucun accident.',8500000,'negociable','Bamako','tres_bon','publiee',89),
(1,3,'iPhone 14 Pro Max 256 Go','iphone-14-pro-max','iPhone 14 Pro Max 256 Go Noir. Boîte origine. Batterie 98%. Aucune rayure.',950000,'fixe','Bamako, ACI 2000','tres_bon','publiee',201),
(2,2,'Moto Yamaha DT 125 — 2021','yamaha-dt125-2021','Yamaha DT 125 en parfait état, peu utilisée. Documentation complète.',850000,'negociable','Sikasso','bon','publiee',54),
(2,5,'Réparation téléphones & ordinateurs','reparation-tel-ordi','Diagnostic gratuit. Remplacement écrans, batteries toutes marques.',5000,'fixe','Sikasso',NULL,'publiee',78),
(3,4,'Cours particuliers Maths / Physique','cours-maths-physique','Prof diplômée, 5 ans d\'exp. Collégiens et lycéens. Déplacement possible.',10000,'fixe','Bamako',NULL,'publiee',34),
(3,6,'Robe de soirée taille 38 — Jamais portée','robe-soiree-38','Robe bordeaux, tissus de qualité, broderies dorées. Portée une seule fois.',45000,'fixe','Bamako','tres_bon','publiee',67),
(1,7,'Canapé 3 places cuir marron','canape-3p-cuir','Canapé cuir véritable, très bon état, 2 ans. 210x90 cm.',120000,'negociable','Bamako, Badalabougou','bon','publiee',45),
(2,9,'Ballon football Nike Taille 5','ballon-nike-t5','Ballon Nike officiel taille 5, neuf en emballage.',15000,'fixe','Sikasso','neuf','publiee',23),
(3,3,'MacBook Air M2 8Go/256Go','macbook-air-m2','MacBook Air M2, 6 mois. Batterie 95 cycles. Chargeur MagSafe inclus.',1200000,'fixe','Bamako','tres_bon','publiee',112),
(1,8,'Chiot Berger Allemand 3 mois','chiot-berger-allemand','Mâle, vacciné, vermifugé, pucé. Carnet de santé.',150000,'fixe','Bamako','neuf','publiee',89),
(2,1,'Villa 4 pièces avec jardin','villa-4p-jardin','Villa résidentielle, cuisine américaine, 2 SdB, garage. Titre foncier.',45000000,'negociable','Bamako, Magnambougou',NULL,'publiee',203);

-- ── Favoris de test ──────────────────────────────────────────
INSERT INTO `favoris` (`user_id`,`annonce_id`) VALUES (2,1),(2,3),(3,2),(1,4),(1,5),(3,10);

-- ── Messages / conversations de test ────────────────────────
INSERT INTO `messages` (`conversation_id`,`annonce_id`,`expediteur`,`destinataire`,`contenu`,`lu`) VALUES
(SHA1(CONCAT('1_1_2')),1,2,1,'Bonjour, l\'appartement est-il toujours disponible ?',1),
(SHA1(CONCAT('1_1_2')),1,1,2,'Oui, il est toujours disponible ! Vous souhaitez le visiter ?',1),
(SHA1(CONCAT('1_1_2')),1,2,1,'Oui, serait-il possible samedi matin ?',0),
(SHA1(CONCAT('3_1_3')),3,3,1,'Bonjour, le prix de l\'iPhone est-il négociable ?',1),
(SHA1(CONCAT('3_1_3')),3,1,3,'Bonjour ! Le prix est fixe mais je peux inclure une coque.',0),
(SHA1(CONCAT('4_1_2')),4,1,2,'Bonjour Mamadou, je suis intéressé par la moto. Puis-je l\'essayer ?',0);

-- ── Notifications de test ────────────────────────────────────
INSERT INTO `notifications` (`user_id`,`type`,`titre`,`corps`,`lien`,`lu`) VALUES
(1,'message_recu','Nouveau message de Mamadou','À propos de : Moto Yamaha DT 125','messages/chat.php?conv='.SHA1('4_1_2'),0),
(1,'message_recu','Nouveau message de Aminata','À propos de : iPhone 14 Pro Max','messages/chat.php?conv='.SHA1('3_1_3'),0),
(2,'message_recu','Nouveau message de Marie','À propos de : Appartement F3','messages/chat.php?conv='.SHA1('1_1_2'),0);
