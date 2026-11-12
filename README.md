# Souk Sfax — boutique en ligne d'artisanat tunisien

Projet TLI2 — ENIS GI2 — 2026/2027. PHP 8 (MVC écrit à la main), MySQL/PDO, Bootstrap 5, JavaScript (fetch).

> README complet (captures, architecture, API) en phase 8. Ci-dessous : démarrage rapide.

## Démarrage rapide avec XAMPP

1. Copier le dossier `souk-sfax` dans `C:\xampp\htdocs\` (ou `/opt/lampp/htdocs/`).
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. phpMyAdmin → onglet **Importer** : `database/schema.sql`, puis `database/seed.sql`.
4. Copier `config/config.example.php` en `config/config.php` (laisser `base_url` à `/souk-sfax`).
5. Ouvrir <http://localhost/souk-sfax/>.

Le module Apache `mod_rewrite` doit être actif (c'est le cas par défaut dans XAMPP).

**Comptes de démonstration**

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Administrateur (`/admin`) | admin@souksfax.tn | Admin@2026 |
| Client | client@souksfax.tn | Client@2026 |

## Sans XAMPP (serveur PHP intégré)

```bash
mysql -u root < database/schema.sql && mysql -u root < database/seed.sql
cp config/config.example.php config/config.php   # puis mettre 'base_url' => ''
php -S localhost:8000 -t public public/index.php
```

## Dépendances et tests

```bash
composer install            # PHPMailer (phase 6) + PHPUnit
vendor/bin/phpunit          # tests unitaires (crée une base souk_sfax_test)
bash tests/smoke_phase2.sh  # test de bout en bout de la phase 2 (curl)
```

## Organisation

```
app/Core         mini-framework : Router, Request, Controller, Model, View, Session, Csrf, Validator, Auth
app/Controllers  contrôleurs (Front Office, Admin/, Api/)
app/Models       accès à la base (une classe par table)
app/Views        templates HTML (layouts/, front/, admin/)
public/          seul dossier exposé : index.php (contrôleur frontal), assets/, uploads/
routes/          web.php (pages) et api.php (REST/JSON)
database/        schema.sql + seed.sql
docs/            spécification, diagrammes UML, plans
```
