-- =====================================================================
--  Souk Sfax — schéma de la base de données (MySQL 8 / MariaDB 10.4+)
--  Projet TLI2 — ENIS GI2 — 2026/2027
-- =====================================================================

SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

DROP DATABASE IF EXISTS souk_sfax;
CREATE DATABASE souk_sfax CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE souk_sfax;

-- ---------------------------------------------------------------------
-- Administrateur (Back Office)
-- ---------------------------------------------------------------------
CREATE TABLE admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe  VARCHAR(255) NOT NULL,              -- hash password_hash()
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Client (Front Office)
-- ---------------------------------------------------------------------
CREATE TABLE clients (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    prenom        VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe  VARCHAR(255) NOT NULL,
    telephone     VARCHAR(20)  NOT NULL,
    adresse       VARCHAR(255) NOT NULL,
    ville         VARCHAR(100) NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catégorie : code, nom, description
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code         VARCHAR(20)  NOT NULL UNIQUE,
    nom          VARCHAR(100) NOT NULL,
    description  TEXT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Produit : chaque produit appartient à UNE catégorie
-- ---------------------------------------------------------------------
CREATE TABLE produits (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(30)   NOT NULL UNIQUE,
    designation     VARCHAR(150)  NOT NULL,
    description     TEXT NULL,
    prix            DECIMAL(10,3) NOT NULL,                 -- en dinars (3 décimales = millimes)
    prix_promo      DECIMAL(10,3) NULL,
    en_promotion    TINYINT(1)    NOT NULL DEFAULT 0,
    quantite_stock  INT UNSIGNED  NOT NULL DEFAULT 0,
    disponible      TINYINT(1)    NOT NULL DEFAULT 1,
    photo           VARCHAR(255)  NULL,                     -- nom du fichier dans public/uploads/produits/
    categorie_id    INT UNSIGNED  NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_produit_categorie FOREIGN KEY (categorie_id)
        REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_prix        CHECK (prix > 0),
    CONSTRAINT chk_promo       CHECK (en_promotion = 0 OR (prix_promo IS NOT NULL AND prix_promo > 0 AND prix_promo < prix)),

    INDEX idx_produit_categorie (categorie_id),
    INDEX idx_produit_promo (en_promotion),
    INDEX idx_produit_prix (prix)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Commande
-- ---------------------------------------------------------------------
CREATE TABLE commandes (
    id                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id              INT UNSIGNED NOT NULL,
    statut                 ENUM('en_attente','validee','expediee','livree','annulee')
                           NOT NULL DEFAULT 'en_attente',
    montant_total          DECIMAL(10,3) NOT NULL,
    adresse_livraison      VARCHAR(255)  NOT NULL,
    ville_livraison        VARCHAR(100)  NOT NULL,
    telephone              VARCHAR(20)   NOT NULL,
    date_livraison_prevue  DATE NULL,                        -- fixée par l'admin à la validation
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_commande_client FOREIGN KEY (client_id)
        REFERENCES clients(id) ON DELETE RESTRICT ON UPDATE CASCADE,

    INDEX idx_commande_client (client_id),
    INDEX idx_commande_statut (statut)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Ligne de commande (copie du nom et du prix au moment de l'achat)
-- ---------------------------------------------------------------------
CREATE TABLE lignes_commande (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id    INT UNSIGNED NOT NULL,
    produit_id     INT UNSIGNED NOT NULL,
    designation    VARCHAR(150)  NOT NULL,
    prix_unitaire  DECIMAL(10,3) NOT NULL,
    quantite       INT UNSIGNED  NOT NULL,
    montant        DECIMAL(10,3) NOT NULL,                   -- prix_unitaire * quantite

    CONSTRAINT fk_ligne_commande FOREIGN KEY (commande_id)
        REFERENCES commandes(id) ON DELETE CASCADE,
    CONSTRAINT fk_ligne_produit FOREIGN KEY (produit_id)
        REFERENCES produits(id) ON DELETE RESTRICT,
    CONSTRAINT chk_quantite CHECK (quantite > 0),

    INDEX idx_ligne_commande (commande_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Historique des statuts (chaque changement est horodaté)
-- ---------------------------------------------------------------------
CREATE TABLE historique_statuts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    commande_id     INT UNSIGNED NOT NULL,
    ancien_statut   VARCHAR(20) NULL,                        -- NULL = création de la commande
    nouveau_statut  VARCHAR(20) NOT NULL,
    admin_id        INT UNSIGNED NULL,                       -- NULL = action du client
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_histo_commande FOREIGN KEY (commande_id)
        REFERENCES commandes(id) ON DELETE CASCADE,
    CONSTRAINT fk_histo_admin FOREIGN KEY (admin_id)
        REFERENCES admins(id) ON DELETE SET NULL,

    INDEX idx_histo_commande (commande_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
