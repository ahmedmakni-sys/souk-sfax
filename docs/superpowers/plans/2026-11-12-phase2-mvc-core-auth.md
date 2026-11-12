# Phase 2 — MVC core + authentication — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A working hand-written MVC skeleton (front controller, router, base classes, config, PDO) with admin and client login, client registration and logout.

**Architecture:** Every request goes `public/index.php` → `Router::dispatch()` → `Controller@action` → `View` (HTML) or `Response::json()` (API). Errors are `HttpException`s caught in one place. The CSRF check is central (in `dispatch`), so no POST can forget it.

**Tech Stack:** PHP 8.1+ (strict_types), MySQL/MariaDB via PDO, Bootstrap 5 (local copy), PHPUnit 9 for tests.

**Spec:** `docs/specs/2026-11-12-souk-sfax-design.md`

## Global Constraints

- No PHP framework. Namespace `App\` → `app/`, loaded by a hand-written PSR-4 autoloader (`app/autoload.php`). `vendor/autoload.php` is also loaded if it exists (PHPMailer, later).
- All SQL goes through PDO prepared statements: `ATTR_EMULATE_PREPARES = false`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `utf8mb4`.
- French UI text. The config is a PHP array in `config/config.php` (git-ignored), copied from `config/config.example.php`.
- `base_url` comes from the config (`/souk-sfax` under XAMPP; `''` for `php -S`).
- Session cookie: name `SOUKSESSID`, `HttpOnly`, `SameSite=Lax`. Session keys are `admin` and `client` (kept separate).
- Passwords are stored with `password_hash(PASSWORD_DEFAULT)` only. Minimum 8 characters.
- Emails are normalised with `strtolower(trim())` before every lookup and insert.

## Review Focus

1. `?redirect=` after login pointing to another site (`//evil.com`, `https://…`) → ignored; the user goes to `/` instead. *(Task 4: `safe_redirect` tests)*
2. Login with an unknown e-mail vs a wrong password → the same message, « E-mail ou mot de passe incorrect ». *(Task 5 smoke test)*
3. Registering `Client@SoukSfax.tn ` when `client@souksfax.tn` exists → « Cet e-mail est déjà utilisé ». *(Task 3: `ClientTest::test_email_lookup_is_case_insensitive`)*
4. A POST without a CSRF token, or with a wrong one → 419 page (or JSON for `/api`), never a PHP error. *(Task 2: router tests + Task 5 smoke)*
5. A trailing slash or the XAMPP sub-folder (`/souk-sfax/connexion/`) → resolves like `/connexion`. *(Task 2: `RequestTest`)*

---

### Task 1: Bootstrap, config, autoload, database

**Files:**
- Create: `app/autoload.php`, `app/helpers.php`, `app/Core/Config.php`, `app/Core/Database.php`, `config/config.example.php`, `config/config.php` (local), `composer.json`, `phpunit.xml`, `tests/bootstrap.php`
- Test: `tests/Core/DatabaseTest.php`

**Interfaces — Produces:**
- `Config::load(array $config): void`, `Config::get(string $dotKey, mixed $default = null): mixed` (e.g. `db.host`)
- `Database::get(): PDO` (singleton), `Database::reset(): void` (tests)
- Helpers: `e(?string): string`, `url(string $path = '/'): string`, `asset(string $path): string`, `safe_redirect(?string $target, string $fallback = '/'): string`

- [ ] Step 1: Test `DatabaseTest::test_get_returns_same_pdo_instance` and `test_emulated_prepares_are_disabled` (asserts `getAttribute(PDO::ATTR_EMULATE_PREPARES)` is false).
- [ ] Step 2: `tests/bootstrap.php` creates the database `souk_sfax_test` from `database/schema.sql` + `seed.sql` (replacing the name `souk_sfax`) and points the Config at it.
- [ ] Step 3: Implement; run `phpunit` → PASS. Commit.

### Task 2: Request, Router, HttpException, Response

**Files:** Create `app/Core/Request.php`, `app/Core/Router.php`, `app/Core/HttpException.php`, `app/Core/Response.php`. Test: `tests/Core/RouterTest.php`, `tests/Core/RequestTest.php`.

**Interfaces — Produces:**
- `new Request(string $method, string $uri, array $query, array $post, array $files, array $headers, string $body, string $baseUrl)`; `Request::fromGlobals(string $baseUrl): self`; `method()`, `path()`, `query(k, default)`, `input(k, default)` (form or JSON body), `json(): array`, `file(k): ?array`, `header(name): ?string`, `isApi(): bool` (path starts with `/api`)
- `HttpException(int $status, string $message = '', array $details = [])`
- `Router::get/post/put/patch/delete(string $pattern, array $handler)` with handler `[Class::class, 'method']`; `match(string $method, string $path): array{0: array, 1: array}` (handler, params) — throws `HttpException(404)` or `HttpException(405)` (message lists the allowed methods); `dispatch(Request $r): void`
- `Response::json(mixed $data, int $status = 200): void`, `Response::redirect(string $url): never`

- [ ] Step 1: RouterTest: `test_matches_static_route`, `test_extracts_named_params` (`/produits/{id}` + `/produits/12` → `['id' => '12']`), `test_unknown_path_throws_404`, `test_wrong_method_throws_405`. RequestTest: `test_strips_base_url_and_trailing_slash` (`/souk-sfax/connexion/` → `/connexion`; `/souk-sfax` → `/`), `test_input_reads_json_body`.
- [ ] Step 2: Run → FAIL. Implement. `dispatch` does three things: (a) for every non-GET/HEAD request, `Csrf::verify(header X-CSRF-Token ?? input _csrf)` or throw 419; (b) instantiate `new $class($request)` and call `$action(...$params)`; (c) catch `HttpException` → JSON `{error, details}` for `/api` paths, otherwise the `errors/error` view with the status code.
- [ ] Step 3: Run → PASS. Commit.

### Task 3: Session, Csrf, Validator, View, Model, Controller, Auth, Models

**Files:** Create `app/Core/{Session,Csrf,Validator,View,Model,Controller,Auth}.php`, `app/Models/{Admin,Client}.php`. Test: `tests/Core/CsrfTest.php`, `tests/Core/ValidatorTest.php`, `tests/Models/ClientTest.php`.

**Interfaces — Produces:**
- `Session::start()`, `get(k, default)`, `set(k, v)`, `has(k)`, `remove(k)`, `regenerate()`, `flash(string $type, string $msg)`, `pullFlashes(): array`
- `Csrf::token(): string` (64 hex chars, stable per session), `Csrf::verify(?string $token): bool` (`hash_equals`)
- `Validator::make(array $data, array $rules): Validator` with rules as a string: `required|email|min:8|max:100|numeric|integer|same:field|in:a,b|regex:/…/`; `fails(): bool`, `errors(): array<string,string>` (first message per field, in French)
- `View::render(string $template, array $data = [], ?string $layout = 'layouts/front'): string`
- `abstract Model`: `protected static string $table`; `static db(): PDO`, `find(int $id): ?array`, `all(string $orderBy = 'id'): array`, `delete(int $id): bool`
- `Admin::findByEmail(string): ?array`; `Client::findByEmail(string): ?array`, `Client::create(array $data): int` (hashes `mot_de_passe` itself)
- `Auth::loginAdmin(array $admin)`, `loginClient(array $client)` (both call `Session::regenerate()` and store only id/nom/prenom/email), `logoutAdmin()`, `logoutClient()`, `admin(): ?array`, `client(): ?array`
- `abstract Controller(Request $request)`: `render(view, data, layout)`, `redirect(path): never`, `json(data, status)`, `requireAdmin(): array`, `requireClient(): array` (page → flash + redirect to the login page with `?redirect=`; API → `HttpException(401)`)

- [ ] Step 1: Tests — CsrfTest: `test_token_is_stable_within_session`, `test_verify_rejects_null_and_wrong_token`. ValidatorTest: `test_required_email_min_same` (messages « Ce champ est obligatoire. », « Adresse e-mail invalide. », « 8 caractères minimum. », « Les deux valeurs ne correspondent pas. »). ClientTest: `test_create_hashes_password` (stored value ≠ plain, `password_verify` true), `test_email_lookup_is_case_insensitive`.
- [ ] Step 2: Run → FAIL. Implement. Run → PASS. Commit.

### Task 4: Front controller, layouts, auth pages

**Files:** Create `public/index.php`, `public/.htaccess`, `.htaccess` (root → public), `public/uploads/.htaccess` (no PHP execution), `routes/web.php`, `routes/api.php`, `app/Controllers/{HomeController,AuthController,CompteController}.php`, `app/Controllers/Admin/{AuthController,DashboardController}.php`, views `layouts/{front,admin}.php`, `partials/flash.php`, `front/{home,connexion,inscription,mes-commandes}.php`, `admin/{connexion,dashboard}.php`, `errors/error.php`, `public/assets/css/app.css`, `public/assets/js/app.js`, local Bootstrap in `public/assets/vendor/bootstrap/`. Test: `tests/HelpersTest.php`.

Routes: `GET /`, `GET|POST /connexion`, `GET|POST /inscription`, `POST /deconnexion`, `GET /mes-commandes` (client only, placeholder until Phase 6), `GET|POST /admin/connexion`, `POST /admin/deconnexion`, `GET /admin` (admin only: counts of products, categories, pending orders, clients).

- [ ] Step 1: HelpersTest: `test_safe_redirect_keeps_local_paths` (`/panier` → `/panier`), `test_safe_redirect_rejects_external` (`//evil.com`, `https://evil.com`, `javascript:x`, `null` → `/`), `test_e_escapes_quotes`.
- [ ] Step 2: Implement. `index.php`: under `php -S`, return false for existing static files; load the autoloader and config; set error display from `app.debug`; set an exception handler (500 + `error_log`); `Session::start()`; load routes; dispatch.
- [ ] Step 3: Registration validation: nom, prenom `required|max:100`; email `required|email|max:190` + unique; telephone `required|regex:/^\+?[0-9 ]{8,20}$/`; adresse `required|max:255`; ville `required|max:100`; mot_de_passe `required|min:8`; confirmation `same:mot_de_passe`. On error, re-render with errors and old values (never the password). On success, log the client in, flash « Bienvenue … », redirect.
- [ ] Step 4: Run `phpunit` → PASS. Commit.

### Task 5: Smoke test + manual check

**Files:** Create `tests/smoke_phase2.sh`.

- [ ] Step 1: The script starts `php -S`, then checks: `/` 200; `/admin` → 302 to `/admin/connexion`; POST `/connexion` without CSRF → 419; wrong password and unknown e-mail give the same message; good login → 302 and the session cookie changes; `/mes-commandes` 200 when logged in; logout → `/mes-commandes` 302; registration with a duplicate e-mail → error shown; `/api/nope` → 404 JSON; `PUT /` → 405.
- [ ] Step 2: Run → all OK. Look at the pages in a browser (desktop + mobile width). Commit.
