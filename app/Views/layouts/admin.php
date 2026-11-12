<?php
/**
 * Layout du Back Office. Si l'admin est connecté : barre latérale + en-tête.
 * Sinon (page de connexion) : la page seule, centrée.
 */
use App\Core\Auth;

$admin = Auth::admin();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$actif = fn (string $p): string => str_ends_with(rtrim($path, '/'), $p) ? 'active' : '';
?>
<!doctype html>
<html lang="fr">
<head>
    <?php require __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="admin">
<?php if ($admin): ?>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="souk-brand souk-brand--light" href="<?= e(url('/admin')) ?>">
            <span class="souk-brand__mark" aria-hidden="true"></span>
            <span>Souk <em>Sfax</em></span>
        </a>
        <span class="admin-sidebar__label">Espace administrateur</span>
        <nav class="admin-nav">
            <a class="<?= $actif('/admin') ?>" href="<?= e(url('/admin')) ?>"><i class="bi bi-grid-1x2"></i> Tableau de bord</a>
            <a class="<?= $actif('/admin/categories') ?>" href="<?= e(url('/admin/categories')) ?>"><i class="bi bi-tags"></i> Catégories</a>
            <a class="<?= $actif('/admin/produits') ?>" href="<?= e(url('/admin/produits')) ?>"><i class="bi bi-box-seam"></i> Produits</a>
            <a class="<?= str_contains($path, '/admin/commandes') ? 'active' : '' ?>" href="<?= e(url('/admin/commandes')) ?>"><i class="bi bi-receipt"></i> Commandes</a>
        </nav>
        <a class="admin-nav__site" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><i class="bi bi-shop"></i> Voir la boutique</a>
    </aside>
    <div class="admin-content">
        <header class="admin-topbar">
            <h1 class="admin-topbar__title"><?= e($titre ?? '') ?></h1>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted-souk"><i class="bi bi-person-badge"></i> <?= e($admin['nom']) ?></span>
                <form method="post" action="<?= e(url('/admin/deconnexion')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-souk btn-sm" type="submit"><i class="bi bi-box-arrow-right"></i> Déconnexion</button>
                </form>
            </div>
        </header>
        <div class="admin-page">
            <?php require __DIR__ . '/../partials/flash.php'; ?>
            <?= $content ?>
        </div>
    </div>
</div>
<?php else: ?>
<main class="admin-login">
    <div class="w-100" style="max-width: 420px">
        <?php require __DIR__ . '/../partials/flash.php'; ?>
        <?= $content ?>
    </div>
</main>
<?php endif; ?>
<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $script): ?>
<script src="<?= e(asset('js/' . $script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
