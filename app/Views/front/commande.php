<?php /** Variables : $commande (avec lignes + historique), $nouvelle */ use App\Models\Commande; use App\Services\Mailer; ?>
<section class="container section pt-3">
    <?php if ($nouvelle): ?>
        <div class="order-success">
            <i class="bi bi-check2-circle"></i>
            <div>
                <h1 class="h3 mb-1">Merci, votre commande est enregistrée</h1>
                <p class="mb-0">Nous la vérifions et vous envoyons un e-mail avec la date de livraison dès qu'elle est validée.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <<?= $nouvelle ? 'h2' : 'h1' ?> class="section__title mb-0"><?= e(Commande::numero($commande)) ?></<?= $nouvelle ? 'h2' : 'h1' ?>>
        <?php $statut = $commande['statut']; require __DIR__ . '/../partials/statut.php'; ?>
    </div>

    <div class="panel mb-3"><?php require __DIR__ . '/../partials/timeline.php'; ?></div>

    <div class="cart">
        <div class="cart__lines panel">
            <h2 class="panel__title">Articles</h2>
            <table class="table souk-table mb-0">
                <thead><tr><th>Produit</th><th class="text-end">Prix unitaire</th><th class="text-center">Qté</th><th class="text-end">Montant</th></tr></thead>
                <tbody>
                <?php foreach ($commande['lignes'] as $l): ?>
                    <tr>
                        <td><?= e($l['designation']) ?></td>
                        <td class="text-end text-nowrap"><?= e(prix($l['prix_unitaire'])) ?></td>
                        <td class="text-center"><?= (int) $l['quantite'] ?></td>
                        <td class="text-end text-nowrap fw-semibold"><?= e(prix($l['montant'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end text-nowrap"><?= e(prix($commande['montant_total'])) ?></th></tr></tfoot>
            </table>
        </div>
        <aside class="cart__summary">
            <h2 class="cart__summary-title">Livraison</h2>
            <p class="mb-1"><?= e($commande['adresse_livraison']) ?></p>
            <p class="mb-1"><?= e($commande['ville_livraison']) ?></p>
            <p class="text-muted-souk"><?= e($commande['telephone']) ?></p>
            <?php if ($commande['date_livraison_prevue'] && in_array($commande['statut'], ['validee', 'expediee'], true)): ?>
                <p class="delivery-date"><i class="bi bi-calendar-check"></i> Livraison prévue le <strong><?= e(Mailer::dateFr($commande['date_livraison_prevue'])) ?></strong></p>
            <?php endif; ?>
            <a class="btn btn-outline-souk w-100 mt-2" href="<?= e(url('/mes-commandes')) ?>">Toutes mes commandes</a>
        </aside>
    </div>
</section>
