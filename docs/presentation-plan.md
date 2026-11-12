# Plan de la présentation (PPT)

Durée visée : 10 à 12 minutes, 13 diapositives. Le binôme se partage la parole : **A** (Back Office, base de données, API) et **B** (Front Office, panier, design).
Les images citées sont dans `docs/uml/` et `docs/screenshots/`.

| # | Titre | Contenu (une idée par diapositive) | Visuel | Qui |
|---|---|---|---|---|
| 1 | Souk Sfax | Boutique en ligne d'artisanat tunisien. Noms du binôme, module TLI2, ENIS GI2, 2026/2027 | `01-accueil.png` | A |
| 2 | Le besoin | Back Office (admin) et Front Office (visiteur, client). Les 4 critères de qualité visés : design original, MVC, UML + base de données, API REST/JSON | Schéma Back / Front | A |
| 3 | Cas d'utilisation | 3 acteurs + le serveur SMTP. « Passer une commande » inclut la connexion ; « Valider » inclut l'e-mail | `use-case.png` | A |
| 4 | Base de données | 7 tables. Pourquoi `lignes_commande` copie le nom et le prix (une commande ne change pas si le prix change). `historique_statuts` horodate chaque changement | `erd.png` | A |
| 5 | Architecture MVC | Le trajet d'une requête : `.htaccess` → `index.php` → `Router` → contrôleur → modèle → vue. Écrit à la main, sans framework | `class-mvc.png` | A |
| 6 | API REST | Verbes HTTP et codes (200, 201, 204, 401, 404, 409, 422). Exemple : `PATCH /api/panier/items/4` → panier recalculé en JSON | Tableau des routes (README) | A |
| 7 | Identité visuelle | Bleu de Sidi Bou Saïd pour les actions, terre cuite pour les prix, motif de zellige pour les vignettes ; polices Fraunces et Manrope ; responsive | `02-catalogue.png` + `15-mobile-accueil.png` | B |
| 8 | Catalogue et recherche | Filtres combinés sans rechargement (`fetch`), URL partageable, tri, pagination | `02-catalogue.png` | B |
| 9 | Panier « à la Jumia » | Session : seulement les id et les quantités ; prix recalculés par le serveur. Le visiteur se connecte pour commander, son panier est conservé | `04-panier.png` | B |
| 10 | Passer une commande | Transaction + `SELECT … FOR UPDATE` : tout ou rien, pas de survente du dernier article | `seq-passer-commande.png` | B |
| 11 | Suivi et e-mail | Machine à états des statuts ; validation avec date de livraison → e-mail PHPMailer (Mailtrap) ; annulation → stock restitué | `seq-valider-commande.png` + `10-admin-commande-validee.png` | A |
| 12 | Sécurité et tests | SQLi, XSS, CSRF, sessions, upload. 73 tests unitaires, 125 tests d'API, 48 tests navigateur, 1 test de concurrence | Tableau sécurité (README) | B |
| 13 | Bilan | Ce que nous avons appris ; pistes : paiement en ligne, avis clients, plusieurs administrateurs | — | A + B |

## Conseils
- Une phrase par idée sur chaque diapositive ; les détails se disent à l'oral.
- Préparer deux questions probables : « Pourquoi le panier est-il en session et pas en base ? » et « Que se passe-t-il si deux clients commandent le dernier article ? » (réponse : diapositive 10).
