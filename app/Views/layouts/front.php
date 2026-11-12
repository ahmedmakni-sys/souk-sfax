<?php
/**
 * Layout du Front Office : en-tête + menu + $content (la page) + pied de page.
 * Variables : $content (HTML de la page), $titre.
 */
use App\Core\Auth;

$client = Auth::client();
?>
<!doctype html>
<html lang="fr">
<head>
    <?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="front">
<header class="souk-header">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand souk-brand" href="<?= e(url('/')) ?>">
                <span class="souk-brand__mark" aria-hidden="true"></span>
                <span>Souk <em>Sfax</em></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"
                    aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu">
                <i class="bi bi-list"></i>
            </button>
            <div class="collapse navbar-collapse" id="menu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/')) ?>">Accueil</a></li>
                </ul>
                <ul class="navbar-nav align-items-lg-center gap-lg-2">
                    <?php if ($client): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle"></i> Bonjour <?= e($client['prenom']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?= e(url('/mes-commandes')) ?>"><i class="bi bi-bag"></i> Mes commandes</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= e(url('/deconnexion')) ?>">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right"></i> Déconnexion</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(url('/connexion')) ?>"><i class="bi bi-person"></i> Connexion</a></li>
                        <li class="nav-item"><a class="btn btn-souk btn-sm" href="<?= e(url('/inscription')) ?>">Créer un compte</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
</header>

<main class="souk-main">
    <div class="container">
        <?php require __DIR__ . '/../partials/flash.php'; ?>
    </div>
    <?= $content /* déjà produit et échappé par la vue */ ?>
</main>

<footer class="souk-footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <span><strong>Souk Sfax</strong> — artisanat tunisien, de l'atelier à votre porte.</span>
        <span class="text-muted-souk">Projet TLI2 · ENIS GI2 · 2026/2027</span>
    </div>
</footer>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
