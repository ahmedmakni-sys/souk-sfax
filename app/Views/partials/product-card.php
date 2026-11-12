<?php
/**
 * Carte produit (même balisage que celle construite en JavaScript dans catalogue.js).
 * Variable : $p (ligne de Produit::search / findDetail).
 */
$enPromo = (bool) $p['en_promotion'];
$remise = $enPromo ? (int) round((1 - (float) $p['prix_promo'] / (float) $p['prix']) * 100) : 0;
$rupture = (int) $p['quantite_stock'] === 0;
$lien = url('/produits/' . (int) $p['id']);
?>
<article class="product-card<?= $rupture ? ' is-out' : '' ?>">
    <a class="product-card__media" href="<?= e($lien) ?>" tabindex="-1" aria-hidden="true">
        <?php if ($p['photo']): ?>
            <img src="<?= e(url('uploads/produits/' . $p['photo'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="product-card__placeholder" data-cat="<?= e($p['categorie_code']) ?>"><span><?= e($p['categorie_code']) ?></span></span>
        <?php endif; ?>
        <?php if ($enPromo): ?><span class="tag tag--promo">-<?= $remise ?> %</span><?php endif; ?>
        <?php if ($rupture): ?><span class="tag tag--out">Rupture de stock</span><?php endif; ?>
    </a>
    <div class="product-card__body">
        <span class="product-card__cat"><?= e($p['categorie_nom']) ?></span>
        <h3 class="product-card__title"><a href="<?= e($lien) ?>"><?= e($p['designation']) ?></a></h3>
        <div class="product-card__foot">
            <div class="price">
                <span class="price__now"><?= e(prix($enPromo ? $p['prix_promo'] : $p['prix'])) ?></span>
                <?php if ($enPromo): ?><del class="price__old"><?= e(prix($p['prix'])) ?></del><?php endif; ?>
            </div>
            <button class="btn-cart" type="button" data-add-to-cart="<?= (int) $p['id'] ?>" <?= $rupture ? 'disabled' : '' ?>
                    aria-label="Ajouter « <?= e($p['designation']) ?> » au panier" title="Ajouter au panier">
                <i class="bi bi-bag-plus"></i>
            </button>
        </div>
    </div>
</article>
