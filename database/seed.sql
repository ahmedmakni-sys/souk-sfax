-- =====================================================================
--  Souk Sfax — données de démonstration
--  À exécuter APRÈS schema.sql
--  Comptes : admin@souksfax.tn / Admin@2026   —   client@souksfax.tn / Client@2026
-- =====================================================================
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;
USE souk_sfax;

INSERT INTO admins (id, nom, email, mot_de_passe) VALUES
(1, 'Administrateur', 'admin@souksfax.tn', '$2y$10$zynoyX68l8kmbioN7x1mAOBRDzIHeCf/iYDu8oAWnGnWaMp7fBpaC');

INSERT INTO clients (id, nom, prenom, email, mot_de_passe, telephone, adresse, ville, created_at) VALUES
(1, 'Ben Salah', 'Amira',  'client@souksfax.tn',          '$2y$10$GYeALr4wl9tM0PlBcx6ZhucRgPE8e7MZLmGtGnSuukaLZzTBesO5a', '+216 22 345 678', '12 rue Habib Maazoun',      'Sfax',  '2026-10-01 10:00:00'),
(2, 'Trabelsi',  'Youssef', 'youssef.trabelsi@example.tn', '$2y$10$GYeALr4wl9tM0PlBcx6ZhucRgPE8e7MZLmGtGnSuukaLZzTBesO5a', '+216 98 765 432', '5 avenue de la République', 'Sousse','2026-10-15 18:30:00');

INSERT INTO categories (id, code, nom, description) VALUES
(1, 'POT', 'Poterie & céramique', 'Pièces tournées et peintes à la main à Nabeul et Guellala (Djerba).'),
(2, 'TAP', 'Tapis & tissages',    'Mergoums, kilims et textiles tissés sur métier traditionnel.'),
(3, 'HUI', 'Huiles & épices',     'Huile d''olive de Sfax, harissa, bsissa et mélanges d''épices du terroir.'),
(4, 'MOD', 'Mode traditionnelle', 'Chéchias, jebbas, babouches et accessoires de l''artisanat tunisien.'),
(5, 'DEC', 'Décoration & cuivre', 'Lanternes, plateaux ciselés et objets de décoration inspirés de la médina.');

INSERT INTO produits (id, reference, designation, description, prix, prix_promo, en_promotion, quantite_stock, disponible, photo, categorie_id) VALUES
-- Poterie & céramique
(1,  'POT-001', 'Tajine en terre cuite de Nabeul (Ø 30 cm)', 'Tajine en argile naturelle, cuit au four à bois, adapté à la cuisson lente.', 45.000, NULL, 0, 25, 1, NULL, 1),
(2,  'POT-002', 'Assiette peinte main — motif poisson', 'Assiette décorative émaillée, motif poisson porte-bonheur, Ø 28 cm.', 32.500, 26.000, 1, 40, 1, NULL, 1),
(3,  'POT-003', 'Jarre de Guellala émaillée verte', 'Jarre façonnée à Djerba, émail vert cuivré, hauteur 40 cm.', 89.000, NULL, 0, 8, 1, NULL, 1),
(4,  'POT-004', 'Service à thé en céramique (théière + 6 verres)', 'Théière en céramique peinte et six verres décorés à la feuille d''or.', 120.000, 99.000, 1, 12, 1, NULL, 1),
-- Tapis & tissages
(5,  'TAP-001', 'Mergoum de Gafsa 120 × 180 cm', 'Tapis tissé main en laine, motifs géométriques berbères aux couleurs naturelles.', 680.000, NULL, 0, 4, 1, NULL, 2),
(6,  'TAP-002', 'Kilim berbère en laine 90 × 150 cm', 'Kilim réversible tissé à plat, teintures végétales.', 420.000, 359.000, 1, 6, 1, NULL, 2),
(7,  'TAP-003', 'Coussin brodé 45 × 45 cm', 'Housse de coussin en coton brodée de motifs de la médina.', 35.000, NULL, 0, 50, 1, NULL, 2),
(8,  'TAP-004', 'Fouta de hammam tissée main', 'Fouta 100 % coton, tissée sur métier à Ksar Hellal, 100 × 190 cm.', 28.000, NULL, 0, 0, 1, NULL, 2),
-- Huiles & épices
(9,  'HUI-001', 'Huile d''olive extra vierge de Sfax — 1 L', 'Première pression à froid, récolte 2026, variété Chemlali.', 24.500, NULL, 0, 120, 1, NULL, 3),
(10, 'HUI-002', 'Huile d''olive bio — bidon 3 L', 'Huile d''olive biologique certifiée, idéale pour la cuisine familiale.', 66.000, 58.000, 1, 60, 1, NULL, 3),
(11, 'HUI-003', 'Harissa artisanale du Cap Bon — 350 g', 'Piments séchés au soleil, ail, carvi et huile d''olive.', 8.900, NULL, 0, 200, 1, NULL, 3),
(12, 'HUI-004', 'Bsissa à l''orge et aux épices — 500 g', 'Mélange traditionnel de céréales grillées et d''épices, à délayer.', 12.000, NULL, 0, 80, 1, NULL, 3),
(13, 'HUI-005', 'Tabel karouia — 200 g', 'Mélange de coriandre et carvi moulus, la base de la cuisine tunisienne.', 6.500, NULL, 0, 150, 1, NULL, 3),
-- Mode traditionnelle
(14, 'MOD-001', 'Chéchia rouge traditionnelle', 'Chéchia en laine feutrée, fabriquée dans les souks de Tunis.', 38.000, NULL, 0, 30, 1, NULL, 4),
(15, 'MOD-002', 'Jebba en lin brodée', 'Jebba pour homme en lin naturel, broderies au fil de soie.', 260.000, NULL, 0, 5, 1, NULL, 4),
(16, 'MOD-003', 'Babouches en cuir de Kairouan', 'Babouches cousues main, cuir de chèvre tanné végétal.', 55.000, 44.000, 1, 20, 1, NULL, 4),
(17, 'MOD-004', 'Sac en alfa tressé', 'Panier en alfa tressé et anses en cuir — retour prévu au printemps.', 42.000, NULL, 0, 18, 0, NULL, 4),
-- Décoration & cuivre
(18, 'DEC-001', 'Lanterne en cuivre ciselé', 'Lanterne ajourée à la main, projette des motifs lumineux, hauteur 35 cm.', 75.000, NULL, 0, 15, 1, NULL, 5),
(19, 'DEC-002', 'Plateau en cuivre gravé Ø 50 cm', 'Plateau gravé au burin, motifs floraux de la médina de Tunis.', 145.000, 119.000, 1, 7, 1, NULL, 5),
(20, 'DEC-003', 'Cage décorative de Sidi Bou Saïd', 'Cage en fer forgé peinte en blanc et bleu, objet emblématique.', 98.000, NULL, 0, 10, 1, NULL, 5),
(21, 'DEC-004', 'Miroir à cadre en zellige', 'Miroir 50 × 70 cm, cadre en carreaux de faïence posés à la main.', 160.000, NULL, 0, 3, 1, NULL, 5);

-- Commandes de démonstration (une par statut)
INSERT INTO commandes (id, client_id, statut, montant_total, adresse_livraison, ville_livraison, telephone, date_livraison_prevue, created_at) VALUES
(1, 1, 'livree',     94.000,  '12 rue Habib Maazoun',      'Sfax',   '+216 22 345 678', '2026-10-24', '2026-10-20 14:12:00'),
(2, 1, 'validee',    79.000,  '12 rue Habib Maazoun',      'Sfax',   '+216 22 345 678', '2026-11-14', '2026-11-09 09:40:00'),
(3, 1, 'en_attente', 101.700, '12 rue Habib Maazoun',      'Sfax',   '+216 22 345 678', NULL,         '2026-11-11 20:05:00'),
(4, 2, 'en_attente', 215.000, '5 avenue de la République', 'Sousse', '+216 98 765 432', NULL,         '2026-11-12 08:30:00'),
(5, 2, 'annulee',    680.000, '5 avenue de la République', 'Sousse', '+216 98 765 432', NULL,         '2026-11-05 11:00:00');

INSERT INTO lignes_commande (commande_id, produit_id, designation, prix_unitaire, quantite, montant) VALUES
(1, 9,  'Huile d''olive extra vierge de Sfax — 1 L', 24.500, 2, 49.000),
(1, 1,  'Tajine en terre cuite de Nabeul (Ø 30 cm)', 45.000, 1, 45.000),
(2, 7,  'Coussin brodé 45 × 45 cm',                  35.000, 1, 35.000),
(2, 16, 'Babouches en cuir de Kairouan',             44.000, 1, 44.000),
(3, 18, 'Lanterne en cuivre ciselé',                 75.000, 1, 75.000),
(3, 11, 'Harissa artisanale du Cap Bon — 350 g',      8.900, 3, 26.700),
(4, 4,  'Service à thé en céramique (théière + 6 verres)', 99.000, 1, 99.000),
(4, 10, 'Huile d''olive bio — bidon 3 L',            58.000, 2, 116.000),
(5, 5,  'Mergoum de Gafsa 120 × 180 cm',            680.000, 1, 680.000);

INSERT INTO historique_statuts (commande_id, ancien_statut, nouveau_statut, admin_id, created_at) VALUES
(1, NULL,         'en_attente', NULL, '2026-10-20 14:12:00'),
(1, 'en_attente', 'validee',    1,    '2026-10-21 09:00:00'),
(1, 'validee',    'expediee',   1,    '2026-10-22 16:30:00'),
(1, 'expediee',   'livree',     1,    '2026-10-24 12:15:00'),
(2, NULL,         'en_attente', NULL, '2026-11-09 09:40:00'),
(2, 'en_attente', 'validee',    1,    '2026-11-10 10:20:00'),
(3, NULL,         'en_attente', NULL, '2026-11-11 20:05:00'),
(4, NULL,         'en_attente', NULL, '2026-11-12 08:30:00'),
(5, NULL,         'en_attente', NULL, '2026-11-05 11:00:00'),
(5, 'en_attente', 'annulee',    1,    '2026-11-05 15:45:00');
