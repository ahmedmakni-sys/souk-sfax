<?php /** Variable : $connecte. Le contenu est construit par panier.js depuis l'API /api/panier. */ ?>
<section class="container section pt-3">
    <h1 class="section__title">Mon panier</h1>
    <div class="cart" id="panier" data-connecte="<?= $connecte ? '1' : '0' ?>"
         data-checkout-url="<?= e(url('/commande/confirmation')) ?>"
         data-login-url="<?= e(url('/connexion?redirect=' . rawurlencode('/commande/confirmation'))) ?>">
        <div class="cart__lines" id="panier-lignes" aria-live="polite">
            <p class="text-muted-souk">Chargement du panier…</p>
        </div>
        <aside class="cart__summary" id="panier-resume" hidden>
            <h2 class="cart__summary-title">Récapitulatif</h2>
            <dl class="cart__totals">
                <div><dt>Articles</dt><dd id="resume-articles">0</dd></div>
                <div><dt>Livraison</dt><dd>Offerte</dd></div>
                <div class="cart__grand"><dt>Total</dt><dd id="resume-total">0,000 DT</dd></div>
            </dl>
            <a class="btn btn-souk btn-lg w-100" id="btn-commander" href="#">Passer la commande</a>
            <p class="small text-muted-souk mt-2 mb-0" id="resume-note">Paiement à la livraison.</p>
        </aside>
    </div>
</section>
