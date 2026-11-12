# Souk Sfax — Design spec

*Projet TLI2 — ENIS GI2 — 2026/2027 — réalisation d'une boutique en ligne (binôme)*
*Status: approved — implemented in Phases 2–6*

## 1. Goal and success criteria

An online shop selling Tunisian artisan products, with a **Back Office** (one authenticated admin) and a **Front Office** (visitors browse, clients buy). It runs locally on XAMPP/WAMP.

The project succeeds when:

1. Every feature in the brief works end to end in the demo video.
2. Each graded criterion is visibly met: original design, hand-written MVC, UML + DB design, REST API + JSON consumed with `fetch()`.
3. Both team members can explain every file.

**Out of scope (YAGNI):** online payment, reviews, coupons, wishlist, multiple admins, admin sign-up, deployment to a public server.

## 2. Decisions taken in Phase 0

| Topic | Decision |
|---|---|
| Theme | Tunisian artisan products — working name **« Souk Sfax »** |
| Language / currency | French UI; prices in **TND with 3 decimals** (`DECIMAL(10,3)`, e.g. `45,500 DT`) |
| Stock | Checked and **decremented when the client places the order**, inside one SQL transaction (`SELECT … FOR UPDATE`). Restored if the order is cancelled. |
| Delivery date | Admin chooses it when clicking **Valider** (pre-filled with today + 3 days, must be ≥ today). It is written in the e-mail. |
| Order statuses | `en_attente → validee → expediee → livree`, plus `annulee` (only from `en_attente` or `validee`). Every change is logged with a timestamp. |
| Promotions | `en_promotion` flag + `prix_promo` (< `prix`). Shown as crossed-out price + « -X % » badge. The cart and order use the promo price. |
| Availability | `disponible` is an admin switch. `quantite_stock = 0` shows « Rupture de stock ». A product can be added to the cart only if `disponible = 1` and stock > 0. |
| Images | JPG / PNG / WebP, ≤ 2 MB, checked by real MIME type (`finfo`), saved with a random name in `public/uploads/produits/`. Seed products use generated placeholder images. |
| Cart | Stored in `$_SESSION['panier']` (`[produit_id => quantite]`). Visitors can fill it, and it survives login because `session_regenerate_id()` keeps session data. Ordering requires login. |
| Client account | nom, prénom, e-mail, mot de passe, téléphone, adresse, ville, plus a « Mes commandes » page (history and statuses). |

## 3. Architecture

### 3.1 Approaches considered

- **A — Hybrid MVC + REST API (chosen).** PHP controllers render each page (layout, header, empty containers) through MVC views. The dynamic parts — catalogue grid and filters, cart, admin tables and forms, order management — call a REST API that returns JSON, and the JS uses `fetch()` to update the page without reloading. Login, registration and logout stay as classic HTML forms (POST, then redirect), which are simpler and safer.
  - *Why:* it shows **both** graded criteria clearly (real MVC views **and** a real REST API) and stays easy to explain.
- **B — Full SPA:** PHP serves only JSON, and all HTML is built in JS. This weakens the "MVC views" part and adds a lot of JS. Rejected.
- **C — Classic server-rendered forms, with the API only for the cart:** the REST criterion would look thin. Rejected.

### 3.2 Request flow

```
Browser ──HTTP──> public/.htaccess (rewrite all to index.php)
                    └─> public/index.php  (front controller: autoload, config, session, routes)
                          └─> Core\Router  ──match(method, path)──> Controller@action
                                 ├─ Page controller  → Model(s) → View (layout + template) → HTML
                                 └─ Api controller   → Model(s) / Services → Response::json(data, status)
```

### 3.3 Folder structure

```
souk-sfax/
├── app/
│   ├── Core/                 # the hand-written mini framework
│   │   ├── Router.php        # registers routes, matches method + path (with {id} params), 404/405
│   │   ├── Controller.php    # base: render(), redirect(), json(), requireAdmin(), requireClient()
│   │   ├── Model.php         # base: shared PDO, find(), all(), delete(), helpers
│   │   ├── Database.php      # PDO singleton (ERRMODE_EXCEPTION, FETCH_ASSOC, real prepared statements)
│   │   ├── View.php          # renders a template inside a layout; e() = htmlspecialchars
│   │   ├── Request.php       # method, path, query, JSON body, files
│   │   ├── Response.php      # json(), status codes
│   │   ├── Session.php       # secure session start, flash messages
│   │   ├── Csrf.php          # token generation + verification (form field and X-CSRF-Token header)
│   │   └── Validator.php     # required, email, numeric, min/max, etc.
│   ├── Controllers/
│   │   ├── HomeController.php, CatalogueController.php, PanierController.php,
│   │   │   AuthController.php, CompteController.php          # Front Office pages
│   │   ├── Admin/  AuthController.php, DashboardController.php,
│   │   │           CategorieController.php, ProduitController.php, CommandeController.php
│   │   └── Api/    CategorieApi.php, ProduitApi.php, PanierApi.php, CommandeApi.php
│   ├── Models/   Admin.php, Client.php, Categorie.php, Produit.php, Commande.php, LigneCommande.php
│   ├── Services/ Panier.php (session cart), CommandeService.php (place / change status, transactions),
│   │             Mailer.php (PHPMailer wrapper), UploadService.php
│   └── Views/
│       ├── layouts/   front.php, admin.php
│       ├── partials/  header, footer, product-card, flash, pagination …
│       ├── front/     home, catalogue, produit, panier, checkout, connexion, inscription, commandes, commande
│       ├── admin/     connexion, dashboard, categories, produits, commandes, commande
│       └── emails/    commande_validee.php
├── config/   config.example.php (committed), config.php (local: DB, SMTP, BASE_URL — git-ignored)
├── routes/   web.php, api.php
├── public/   index.php, .htaccess, assets/{css,js,img,fonts}, uploads/produits/
├── database/ schema.sql, seed.sql
├── docs/     specs/, uml/ (PlantUML sources + PNG)
├── tests/    PHPUnit tests for business rules + an API smoke-test script
├── composer.json   # PSR-4 autoload "App\\" → app/, phpmailer/phpmailer, phpunit (dev)
└── README.md
```

`BASE_URL` (e.g. `/souk-sfax/public`) is set in the config, so the app works from a sub-folder of `htdocs`.

## 4. Data model

See `docs/uml/erd.png`, `docs/uml/class-domaine.png` and `database/schema.sql`. UML: `use-case`, `class-mvc`, `class-domaine`, `seq-passer-commande`, `seq-valider-commande`.

- `admins` (id, nom, email UNIQUE, mot_de_passe)
- `clients` (id, nom, prenom, email UNIQUE, mot_de_passe, telephone, adresse, ville, created_at)
- `categories` (id, **code UNIQUE**, nom, description)
- `produits` (id, **reference UNIQUE**, designation, description, prix, prix_promo NULL, en_promotion, quantite_stock, disponible, photo NULL, categorie_id → categories **ON DELETE RESTRICT**, created_at, updated_at)
- `commandes` (id, client_id → clients, statut ENUM, montant_total, adresse_livraison, ville_livraison, telephone, date_livraison_prevue NULL, created_at, updated_at)
- `lignes_commande` (id, commande_id → commandes ON DELETE CASCADE, produit_id → produits RESTRICT, designation, prix_unitaire, quantite, montant). This is a **snapshot**: the line keeps the name and price at the time of the order, so later price edits don't change past orders.
- `historique_statuts` (id, commande_id, ancien_statut NULL, nouveau_statut, admin_id NULL, created_at). This is the timestamped history of every status change.

CHECK constraints: prix > 0, quantite_stock ≥ 0, prix_promo < prix, quantite > 0.
Indexes: produits(categorie_id), produits(en_promotion), produits(prix), commandes(client_id), commandes(statut), lignes(commande_id).

## 5. Routes

### 5.1 Pages (HTML, MVC views)

| Method + path | Who | Page |
|---|---|---|
| GET `/` | all | Home: hero, categories, promotions |
| GET `/produits` | all | Catalogue: filters (category, keyword, min/max price, promotions only); grid loaded by `fetch('/api/produits?...')`; filters reflected in the URL |
| GET `/produits/{id}` | all | Product details + quantity selector + « Ajouter au panier » |
| GET `/panier` | all | Cart table (live) |
| GET `/commande/confirmation` | client | Checkout: address/phone (pre-filled), recap, « Confirmer la commande » |
| GET, POST `/inscription` · `/connexion`; POST `/deconnexion` | visitor / client | Classic forms with CSRF |
| GET `/mes-commandes`, `/mes-commandes/{id}` | client | Order history and details |
| GET, POST `/admin/connexion`; POST `/admin/deconnexion` | admin | Admin login |
| GET `/admin` | admin | Dashboard: counts, pending orders, low stock |
| GET `/admin/categories`, `/admin/produits`, `/admin/commandes`, `/admin/commandes/{id}` | admin | Tables + modal forms, driven by the API |

### 5.2 REST API (JSON)

All responses use the form `{"data": …}` or `{"error": "message", "details": {...}}`. Every non-GET request must send the `X-CSRF-Token` header.

| Method | Endpoint | Who | Success | Errors |
|---|---|---|---|---|
| GET | `/api/categories` | all | 200 list | |
| POST | `/api/categories` | admin | 201 | 422 validation, 409 duplicate code |
| PUT | `/api/categories/{id}` | admin | 200 | 404, 422, 409 |
| DELETE | `/api/categories/{id}` | admin | 204 | 404, **409 if it still has products** |
| GET | `/api/produits?categorie=&q=&min=&max=&promo=1&page=&tri=` | all | 200 `{data, meta:{page,total}}` | 400 bad filter |
| GET | `/api/produits/{id}` | all | 200 | 404 |
| POST | `/api/produits` (multipart: fields + photo) | admin | 201 | 422, 409 duplicate reference |
| PUT | `/api/produits/{id}` (JSON fields) | admin | 200 | 404, 422, 409 |
| POST | `/api/produits/{id}/photo` (multipart) | admin | 200 | 404, 422 bad file |
| DELETE | `/api/produits/{id}` | admin | 204 | 404, **409 if it appears in orders** (then mark it unavailable instead) |
| GET | `/api/panier` | all | 200 `{lignes, total, nb_articles}` | |
| POST | `/api/panier/items` `{produit_id, quantite}` | all | 200 cart | 404, 409 unavailable / not enough stock, 422 |
| PATCH | `/api/panier/items/{produit_id}` `{quantite}` | all | 200 cart | 404, 409, 422 |
| DELETE | `/api/panier/items/{produit_id}` | all | 200 cart | 404 |
| POST | `/api/commandes` `{adresse, ville, telephone}` | client | 201 order | 401, 422 empty cart/fields, **409 stock changed** (lists the products) |
| GET | `/api/commandes` | client (own orders only) | 200 | 401 |
| GET | `/api/commandes/{id}` | owner | 200 with lines + history | 401, 404 (also for another client's order) |
| GET | `/api/admin/commandes?statut=` | admin | 200 | 401 |
| GET | `/api/admin/commandes/{id}` | admin | 200 with lines, history, client | 401, 404 |
| PATCH | `/api/admin/commandes/{id}/statut` `{statut, date_livraison_prevue?}` | admin | 200 `{commande, email_envoye}` | 404, 422 invalid transition / date |

*Ruling (Phase 3):* the admin order endpoints live under `/api/admin/…`, because the admin and a client can be logged in in the same browser and one endpoint would have to guess which role is asking.

The admin sees unavailable products too: `GET /api/produits?tous=1` is honoured only for an admin session.

## 6. Key flows

**Add to cart.** The JS sends `POST /api/panier/items`. `Panier` (service) loads the product, checks `disponible`, and checks that `stock ≥ quantity already in cart + new quantity`. It updates the session and returns the whole cart as JSON. The header badge and the totals update without reloading. The client never sends prices: totals are always computed on the server from the database.

**Place an order** (`CommandeService::passer`). `BEGIN` → lock each product row in the cart (`SELECT … FOR UPDATE`) → check availability and stock → insert `commandes` and `lignes_commande` with the price snapshot → `UPDATE produits SET quantite_stock = quantite_stock - ?` → insert into `historique_statuts` (NULL → en_attente) → `COMMIT` → empty the cart. Any problem → `ROLLBACK` and return 409 with the list of products at fault.

**Change status** (`CommandeService::changerStatut`). It checks that the transition is allowed (table in §2). For `validee` it requires the delivery date. For `annulee` it restores stock. It writes the order and the history inside a transaction and commits. **After** the commit, if the new status is `validee`, it sends the e-mail through `Mailer`. If the mail fails, the status change is kept, the response has `email_envoye: false`, and the admin sees a warning toast. The error is logged.

## 7. Security

| Threat | Measure |
|---|---|
| SQL injection | PDO prepared statements everywhere (`ATTR_EMULATE_PREPARES = false`); ORDER BY only from a whitelist |
| XSS | Every output goes through `e()` (`htmlspecialchars`, ENT_QUOTES, UTF-8). JS inserts user data with `textContent`, never `innerHTML` with raw data. |
| CSRF | Per-session token; hidden field in forms; `X-CSRF-Token` header in `fetch()` (token read from a `<meta>` tag); checked on every POST/PUT/PATCH/DELETE |
| Passwords | `password_hash()` / `password_verify()`; minimum 8 characters |
| Session fixation / theft | `session_regenerate_id(true)` on login; cookie `HttpOnly`, `SameSite=Lax` |
| Access control | `requireAdmin()` / `requireClient()` in the base controller. Pages redirect to the login page; the API answers 401/403. Admin and client sessions use separate keys. A client can only read their own orders. |
| Uploads | Size ≤ 2 MB, MIME type checked with `finfo` (not the file extension), random file name, no execution in `uploads/` (`.htaccess`) |
| Price tampering | Prices and totals are always recomputed on the server |
| Errors | `display_errors` off outside dev; a generic message for the user and details in the log |

## 8. Visual identity (direction — finalised in Phase 4)

- **Mood:** a warm, modern souk: sand background, terracotta accents, Sidi Bou Saïd blue, thin borders with a geometric zellige motif. It should feel nothing like default Bootstrap.
- **Palette:** sand `#F6EFE4`, terracotta `#B5532E`, Sidi Bou Saïd blue `#1E5AA8`, olive `#5E6B3A`, ink `#2A211B`.
- **Fonts (self-hosted, so the demo works offline):** a characterful serif for headings and a clean sans-serif for text.
- Bootstrap 5 is used for the grid and components, re-themed through CSS variables and custom components (product card, price/promo badge, quantity stepper, toasts).
- Responsive from 360 px (mobile cart in card layout instead of a table).

## 9. Error handling and testing

- The API returns errors in a consistent JSON shape with the right status code. The JS shows them as toasts. Forms show validation errors next to the fields.
- **PHPUnit** covers the business rules: cart totals and stock checks, allowed status transitions, order placement (including the stock-conflict rollback). Tests run against a separate test database.
- `tests/api_smoke.sh` calls every endpoint with curl and checks the status codes.
- Phase 7: full end-to-end check of every feature in a real browser, desktop and mobile widths.

## 10. Demo accounts (seed)

- Admin: `admin@souksfax.tn` / `Admin@2026`
- Client: `client@souksfax.tn` / `Client@2026` (has orders in several statuses, for the demo)

## 11. Phases

| Phase | Content |
|---|---|
| 1 | This spec, UML, schema + seed ← **now** |
| 2 | MVC core (router, base classes, config, DB) + admin and client auth |
| 3 | Back Office: categories, products (upload) |
| 4 | Front Office: home, catalogue, details, search/filters, promotions + visual identity |
| 5 | Cart (API + fetch) and checkout |
| 6 | Order tracking (admin + « Mes commandes ») + e-mail on validation |
| 7 | Design polish, responsiveness, security review, end-to-end browser test |
| 8 | README (XAMPP install), PPT outline, demo video script, final zip |
