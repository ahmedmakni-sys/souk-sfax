<?php /** Variables : $client, $contenu (lignes, total, nb_articles). La commande est envoyée par checkout.js. */ ?>
<section class="container section pt-3">
    <h1 class="section__title">Valider ma commande</h1>
    <div class="cart">
        <form class="cart__lines panel" id="form-commande" novalidate>
            <h2 class="panel__title"><i class="bi bi-geo-alt"></i> Adresse de livraison</h2>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="c-adresse">Adresse</label>
                    <input class="form-control" id="c-adresse" name="adresse" value="<?= e($client['adresse']) ?>" required maxlength="255" autocomplete="street-address">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="c-ville">Ville</label>
                    <input class="form-control" id="c-ville" name="ville" value="<?= e($client['ville']) ?>" required maxlength="100" autocomplete="address-level2">
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="c-telephone">Téléphone</label>
                    <input class="form-control" id="c-telephone" name="telephone" value="<?= e($client['telephone']) ?>" required autocomplete="tel">
                </div>
            </div>
            <div class="alert alert-warning souk-alert mt-3 mb-0" id="conflit" hidden role="alert"></div>
            <p class="small text-muted-souk mt-3 mb-0"><i class="bi bi-cash-coin"></i> Vous payez à la livraison. Vous recevrez un e-mail dès que la commande sera validée, avec la date de livraison.</p>
        </form>

        <aside class="cart__summary">
            <h2 class="cart__summary-title">Votre commande</h2>
            <ul class="summary-lines">
                <?php foreach ($contenu['lignes'] as $l): ?>
                    <li>
                        <span><?= e($l['designation']) ?> <span class="text-muted-souk">× <?= (int) $l['quantite'] ?></span></span>
                        <strong><?= e(prix($l['montant'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="cart__totals">
                <div><dt>Livraison</dt><dd>Offerte</dd></div>
                <div class="cart__grand"><dt>Total</dt><dd><?= e(prix($contenu['total'])) ?></dd></div>
            </dl>
            <button class="btn btn-souk btn-lg w-100" type="submit" form="form-commande" id="btn-confirmer">Confirmer la commande</button>
            <a class="d-block text-center small mt-2" href="<?= e(url('/panier')) ?>">Modifier le panier</a>
        </aside>
    </div>
</section>
