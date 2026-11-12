<?php
/** Variables : $p (produit + catégorie), $similaires */
$enPromo = (bool) $p['en_promotion'];
$stock = (int) $p['quantite_stock'];
$remise = $enPromo ? (int) round((1 - (float) $p['prix_promo'] / (float) $p['prix']) * 100) : 0;
?>
<section class="container section pt-3">
    <nav aria-label="Fil d'Ariane">
        <ol class="breadcrumb souk-breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('/')) ?>">Accueil</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('/produits?categorie=' . (int) $p['categorie_id'])) ?>"><?= e($p['categorie_nom']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($p['designation']) ?></li>
        </ol>
    </nav>

    <div class="product-detail">
        <div class="product-detail__media">
            <?php if ($p['photo']): ?>
                <img src="<?= e(url('uploads/produits/' . $p['photo'])) ?>" alt="<?= e($p['designation']) ?>">
            <?php else: ?>
                <span class="product-card__placeholder product-card__placeholder--lg" data-cat="<?= e($p['categorie_code']) ?>"><span><?= e($p['categorie_code']) ?></span></span>
            <?php endif; ?>
            <?php if ($enPromo): ?><span class="tag tag--promo tag--lg">-<?= $remise ?> %</span><?php endif; ?>
        </div>

        <div class="product-detail__info">
            <a class="product-card__cat" href="<?= e(url('/produits?categorie=' . (int) $p['categorie_id'])) ?>"><?= e($p['categorie_nom']) ?></a>
            <h1 class="product-detail__title"><?= e($p['designation']) ?></h1>
            <p class="text-muted-souk small mb-3">Réf. <?= e($p['reference']) ?></p>

            <div class="price price--lg mb-3">
                <span class="price__now"><?= e(prix($enPromo ? $p['prix_promo'] : $p['prix'])) ?></span>
                <?php if ($enPromo): ?>
                    <del class="price__old"><?= e(prix($p['prix'])) ?></del>
                    <span class="price__save">Vous économisez <?= e(prix((float) $p['prix'] - (float) $p['prix_promo'])) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($stock === 0): ?>
                <p class="stock stock--out"><i class="bi bi-x-circle"></i> Rupture de stock</p>
            <?php elseif ($stock <= 5): ?>
                <p class="stock stock--low"><i class="bi bi-exclamation-circle"></i> Plus que <?= $stock ?> en stock</p>
            <?php else: ?>
                <p class="stock stock--ok"><i class="bi bi-check-circle"></i> En stock</p>
            <?php endif; ?>

            <?php if ($stock > 0): ?>
                <div class="buy-box">
                    <div class="qty" data-qty>
                        <button type="button" class="qty__btn" data-step="-1" aria-label="Diminuer la quantité"><i class="bi bi-dash"></i></button>
                        <input class="qty__input" type="number" id="quantite" value="1" min="1" max="<?= $stock ?>" aria-label="Quantité">
                        <button type="button" class="qty__btn" data-step="1" aria-label="Augmenter la quantité"><i class="bi bi-plus"></i></button>
                    </div>
                    <button class="btn btn-souk btn-lg flex-grow-1" type="button" data-add-to-cart="<?= (int) $p['id'] ?>" data-qty-input="#quantite">
                        <i class="bi bi-bag-plus"></i> Ajouter au panier
                    </button>
                </div>
            <?php endif; ?>

            <?php if ($p['description']): ?>
                <div class="product-detail__desc">
                    <h2 class="h6 text-muted-souk">Description</h2>
                    <p><?= nl2br(e($p['description'])) ?></p>
                </div>
            <?php endif; ?>
            <ul class="product-detail__perks">
                <li><i class="bi bi-truck"></i> Livraison partout en Tunisie</li>
                <li><i class="bi bi-cash-coin"></i> Paiement à la livraison</li>
            </ul>
        </div>
    </div>
</section>

<?php if ($similaires): ?>
<section class="container section">
    <h2 class="section__title">Dans la même catégorie</h2>
    <div class="product-grid">
        <?php foreach ($similaires as $p) { require __DIR__ . '/../partials/product-card.php'; } ?>
    </div>
</section>
<?php endif; ?>
