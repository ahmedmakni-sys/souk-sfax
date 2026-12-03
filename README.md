# Souk Sfax — boutique en ligne d'artisanat tunisien

Projet du module **Techniques et Langages Internet 2**, ENIS, GI2, 2026/2027.
Boutique en ligne avec un **Back Office** (administrateur) et un **Front Office** (visiteurs et clients),
réalisée en HTML5, CSS3, JavaScript (Fetch API), Bootstrap 5, PHP 8 orienté objet et MySQL (PDO).

![Accueil](docs/screenshots/01-accueil.png)

## Sommaire

1. [Fonctionnalités](#fonctionnalités)
2. [Installation (XAMPP ou Docker)](#installation-avec-xampp)
3. [Comptes de démonstration](#comptes-de-démonstration)
4. [Architecture MVC](#architecture-mvc)
5. [API REST](#api-rest)
6. [Sécurité](#sécurité)
7. [Tests](#tests)
8. [Conception (UML et base de données)](#conception)

## Fonctionnalités

**Back Office** (`/admin`, administrateur authentifié)
- Tableau de bord : nombre de produits, catégories, clients, commandes en attente, produits en stock faible.
- Catégories : ajout, modification, suppression (code, nom, description). Une catégorie qui contient des produits ne peut pas être supprimée.
- Produits : ajout, modification, suppression avec référence, désignation, description, prix, quantité en stock, photo, disponibilité, promotion et prix promo. Recherche et filtre par catégorie, pagination.
- Commandes : liste filtrable par statut, détail, changement de statut (en attente → validée → expédiée → livrée, ou annulée).
  À la **validation**, l'administrateur choisit la date de livraison et le client reçoit un **e-mail** (PHPMailer). L'annulation restitue le stock.

**Front Office**
- Visiteur : catalogue, détail d'un produit, recherche par catégorie, mot-clé, fourchette de prix et « promotions uniquement », avec tri et pagination, sans rechargement de la page.
- Client : inscription, connexion, déconnexion, historique et suivi de ses commandes (frise d'avancement).
- Panier inspiré de Jumia : ajout avec quantité, affichage (produit, prix unitaire, quantité, montant de la ligne, total), modification de la quantité, suppression d'une ligne, avec mise à jour en direct. Un visiteur peut remplir son panier ; il doit se connecter pour commander (le panier est conservé). Le stock est vérifié à la commande.

## Installation avec XAMPP

Prérequis : XAMPP avec PHP 8.1 ou plus récent, [Composer](https://getcomposer.org/).

1. Copier le dossier `souk-sfax` dans `C:\xampp\htdocs\` (Linux : `/opt/lampp/htdocs/`).
2. Démarrer **Apache** et **MySQL** dans le panneau de contrôle XAMPP.
3. Ouvrir phpMyAdmin (<http://localhost/phpmyadmin>) → onglet **Importer** → `database/schema.sql`, puis `database/seed.sql`.
4. Copier `config/config.example.php` en `config/config.php`. Garder `base_url` à `/souk-sfax` si le dossier s'appelle ainsi.
5. Dans un terminal, dans le dossier du projet : `composer install` (installe PHPMailer).
6. Ouvrir <http://localhost/souk-sfax/>.

**E-mails (Mailtrap)** : créez un compte gratuit sur <https://mailtrap.io>, ouvrez *Email Testing → Inbox → SMTP Settings*
et recopiez l'hôte, le port, l'identifiant et le mot de passe dans la section `mail` de `config/config.php`.
Les e-mails envoyés à la validation d'une commande apparaissent alors dans la boîte Mailtrap.
Sans configuration SMTP, la validation fonctionne quand même : l'administrateur est averti que l'e-mail n'a pas pu partir.

> Avant la démo, réimportez `schema.sql` puis `seed.sql` pour repartir de données propres.
>
> Sous Linux ou macOS, Apache doit pouvoir écrire les photos : `chmod -R 777 public/uploads` (ou `chown` vers l'utilisateur d'Apache).

**Avec Docker Desktop** (sans XAMPP) : démarrer Docker Desktop puis double-cliquer sur `lancer.bat`
(ou `docker compose up -d --build`). La boutique est sur <http://localhost:8088/souk-sfax/>, MariaDB sur le port 3307.
Arrêter : `docker compose down` ; repartir de données propres : `docker compose down -v` puis relancer.
Après une modification du code, relancer `lancer.bat` (l'image est reconstruite).

**Sans XAMPP** (serveur intégré de PHP) : `php -S localhost:8000 -t public public/index.php` avec `'base_url' => ''`.

## Comptes de démonstration

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur (<http://localhost/souk-sfax/admin>) | admin@souksfax.tn | Admin@2026 |
| Cliente (Amira, 3 commandes) | client@souksfax.tn | Client@2026 |

Les données contiennent 5 catégories, 21 produits (dont 6 en promotion, 1 en rupture et 1 masqué) et 5 commandes, une par statut.

## Architecture MVC

Le mini-framework est écrit à la main (aucun framework PHP). Chaque requête suit le même chemin :

```
Navigateur ─▶ .htaccess ─▶ public/index.php (contrôleur frontal)
                               │  autoloader, config, session, routes
                               ▼
                         Core\Router::dispatch()  ── vérifie le jeton CSRF (POST/PUT/PATCH/DELETE)
                               │  trouve la route « GET /produits/{id} » …
                ┌──────────────┴──────────────┐
                ▼                             ▼
     Contrôleur de page                Contrôleur API (Api\…)
     Model(s) → View (HTML)            Model(s) / Services → JSON
```

| Dossier | Rôle |
|---|---|
| `app/Core/` | Router, Request, Response, Controller et Model de base, View, Database (PDO), Session, Csrf, Validator, Auth, HttpException |
| `app/Models/` | Une classe par table : Categorie, Produit, Client, Admin, Commande, LigneCommande, HistoriqueStatut |
| `app/Services/` | Règles métier testables : `Panier` (session), `CommandeService` (transactions, machine à états), `Mailer` (PHPMailer), `UploadService` |
| `app/Controllers/` | Pages du Front Office, `Admin/` (pages du Back Office), `Api/` (API REST) |
| `app/Views/` | `layouts/`, `partials/`, `front/`, `admin/`, `emails/` |
| `routes/` | `web.php` (pages) et `api.php` (JSON) |
| `public/` | Seul dossier accessible : `index.php`, `assets/` (CSS, JS, polices, Bootstrap en local), `uploads/` |

Les pages sont produites en PHP (vues MVC) ; les parties dynamiques (grille du catalogue, panier, tableaux et formulaires
du Back Office, suivi des commandes) appellent l'API REST avec `fetch()` et se mettent à jour sans recharger la page.

## API REST

Réponses en JSON : `{"data": …}` en cas de succès, `{"error": "…", "details": {…}}` en cas d'erreur.
Chaque requête qui modifie des données doit envoyer l'en-tête `X-CSRF-Token`.

| Méthode | Route | Accès | Codes |
|---|---|---|---|
| GET | `/api/categories` | public | 200 |
| POST · PUT · DELETE | `/api/categories`, `/api/categories/{id}` | admin | 201 · 200 · 204, 409 si la catégorie contient des produits, 422 |
| GET | `/api/produits?categorie=&q=&min=&max=&promo=1&tri=&page=` | public | 200, 400 si le filtre est invalide |
| GET | `/api/produits/{id}` | public | 200, 404 |
| POST | `/api/produits` (multipart, avec photo) | admin | 201, 409 si la référence existe, 422 |
| PUT | `/api/produits/{id}` (JSON) | admin | 200, 404, 409, 422 |
| POST | `/api/produits/{id}/photo` | admin | 200, 422 si le fichier est refusé |
| DELETE | `/api/produits/{id}` | admin | 204, 409 si le produit a été commandé |
| GET · DELETE | `/api/panier` | public | 200 |
| POST | `/api/panier/items` `{produit_id, quantite}` | public | 200, 404, 409 si le stock est insuffisant, 422 |
| PATCH · DELETE | `/api/panier/items/{id}` | public | 200, 404, 409, 422 |
| POST | `/api/commandes` `{adresse, ville, telephone}` | client | 201, 401, 409 si le stock a changé, 422 |
| GET | `/api/commandes`, `/api/commandes/{id}` | client (ses commandes uniquement) | 200, 401, 404 |
| GET | `/api/admin/commandes?statut=`, `/api/admin/commandes/{id}` | admin | 200, 401, 404 |
| PATCH | `/api/admin/commandes/{id}/statut` `{statut, date_livraison_prevue}` | admin | 200 `{data, email_envoye}`, 404, 422 si la transition est interdite |

## Sécurité

| Risque | Protection |
|---|---|
| Injection SQL | Requêtes préparées PDO partout (`ATTR_EMULATE_PREPARES = false`), tris limités à une liste blanche |
| XSS | `e()` (`htmlspecialchars`) sur chaque affichage PHP ; en JavaScript, le DOM est construit avec `textContent` (fonction `h()`), jamais `innerHTML` |
| CSRF | Jeton par session, vérifié dans le routeur pour toute requête qui modifie des données (champ caché ou en-tête `X-CSRF-Token`) |
| Mots de passe | `password_hash()` / `password_verify()` ; même message et même durée de réponse si l'e-mail est inconnu |
| Session | `session_regenerate_id()` à la connexion, cookie `HttpOnly` et `SameSite=Lax`, mode strict |
| Accès | `requireAdmin()` / `requireClient()` ; un client ne voit que ses propres commandes (404 sinon) |
| Upload | 2 Mo maximum, type vérifié sur le contenu (`finfo`), nom aléatoire, PHP interdit dans `uploads/` |
| Prix | Jamais envoyés par le navigateur : totaux recalculés depuis la base ; prix figé dans la commande |
| Concurrence | Transactions avec `SELECT … FOR UPDATE` : deux clients ne peuvent pas acheter le dernier article, deux admins ne peuvent pas annuler deux fois la même commande |
| Redirections | `?redirect=` limité aux chemins internes |

## Tests

| Commande | Contenu |
|---|---|
| `vendor/bin/phpunit` | 73 tests unitaires (routeur, validation, CSRF, modèles, panier, commandes, transitions, upload) sur une base `souk_sfax_test` séparée |
| `php tests/api_test.php http://localhost/souk-sfax` | 125 vérifications de l'API REST par de vrais appels HTTP |
| `php tests/concurrence_test.php http://localhost/souk-sfax` | 6 administrateurs annulent les mêmes commandes en même temps : le stock n'est restitué qu'une fois |
| `bash tests/smoke_phase2.sh` | 36 vérifications des pages et de l'authentification (serveur PHP intégré) |
| `cd tests/e2e && npm install && BASE_URL=http://localhost/souk-sfax node e2e.js` | 48 vérifications dans un vrai navigateur, sur ordinateur et mobile, avec captures d'écran dans `docs/screenshots/` |

Les tests d'API et de navigateur modifient la base : réimportez `schema.sql` puis `seed.sql` ensuite.

## Conception

- Spécification : [`docs/specs/2026-11-12-souk-sfax-design.md`](docs/specs/2026-11-12-souk-sfax-design.md)
- Diagrammes UML (sources PlantUML et PNG) dans [`docs/uml/`](docs/uml/) : cas d'utilisation, classes (noyau MVC, modèles et services), séquences « passer une commande » et « valider une commande », modèle de la base de données.
- Script SQL : [`database/schema.sql`](database/schema.sql) (clés étrangères, index, contraintes CHECK) et [`database/seed.sql`](database/seed.sql).
- Présentation : [`docs/presentation-plan.md`](docs/presentation-plan.md) · Vidéo : [`docs/script-video-demo.md`](docs/script-video-demo.md)

| Panier | Suivi d'une commande | Back Office |
|---|---|---|
| ![Panier](docs/screenshots/04-panier.png) | ![Suivi](docs/screenshots/11-suivi-client.png) | ![Commande validée](docs/screenshots/10-admin-commande-validee.png) |
#   s o u k - s f a x  
 