<?php /** Balises <head> communes au Front et au Back Office. */ use App\Core\Csrf; ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- Jeton CSRF lu par app.js et envoyé dans l'en-tête X-CSRF-Token des requêtes fetch() -->
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<meta name="base-url" content="<?= e(url('/')) ?>">
<title><?= e(($titre ?? '') !== '' ? $titre . ' · Souk Sfax' : 'Souk Sfax') ?></title>
<link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
