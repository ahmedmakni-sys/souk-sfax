<?php /** Variables : $categories, $promotions, $nouveautes */ ?>
<section class="hero">
    <div class="container"><div class="hero__inner">
        <p class="hero__kicker">Artisanat tunisien, de l'atelier à votre porte</p>
        <h1 class="hero__title">Le souk de Sfax, chez vous.</h1>
        <p class="hero__lead">Poteries de Nabeul, mergoums de Gafsa, huile d'olive de Sfax, cuivre ciselé de la médina :
            des pièces faites main, choisies auprès des artisans.</p>
        <div class="hero__actions">
            <a class="btn btn-souk btn-lg" href="<?= e(url('/produits')) ?>">Découvrir le catalogue</a>
            <a class="btn btn-outline-souk btn-lg" href="<?= e(url('/produits?promo=1')) ?>"><i class="bi bi-percent"></i> Promotions</a>
        </div>
    </div></div>
</section>

<section class="container section">
    <div class="section__head">
        <h2 class="section__title">Nos univers</h2>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $categorie): ?>
            <div class="col-sm-6 col-lg-4">
                <a class="cat-tile" href="<?= e(url('/produits?categorie=' . (int) $categorie['id'])) ?>">
                    <span class="cat-tile__code"><?= (int) $categorie['nb_produits'] ?> articles</span>
                    <h3 class="cat-tile__name"><?= e($categorie['nom']) ?></h3>
                    <p class="cat-tile__desc"><?= e($categorie['description']) ?></p>
                    <span class="cat-tile__go">Voir les articles</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($promotions): ?>
<section class="container section">
    <div class="section__head">
        <h2 class="section__title">Les bonnes affaires du souk</h2>
        <a class="section__link" href="<?= e(url('/produits?promo=1')) ?>">Toutes les promotions</a>
    </div>
    <div class="product-grid">
        <?php foreach ($promotions as $p) { require __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
</section>
<?php endif; ?>

<section class="container section">
    <div class="section__head">
        <h2 class="section__title">Nouveautés</h2>
        <a class="section__link" href="<?= e(url('/produits')) ?>">Tout le catalogue</a>
    </div>
    <div class="product-grid">
        <?php foreach ($nouveautes as $p) { require __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
</section>

<section class="container section">
    <div class="promises">
        <div><i class="bi bi-truck"></i><strong>Livraison partout en Tunisie</strong><span>Date de livraison confirmée par e-mail</span></div>
        <div><i class="bi bi-hand-thumbs-up"></i><strong>Fait main</strong><span>Directement auprès des artisans</span></div>
        <div><i class="bi bi-cash-coin"></i><strong>Paiement à la livraison</strong><span>Aucune carte bancaire demandée</span></div>
    </div>
</section>
