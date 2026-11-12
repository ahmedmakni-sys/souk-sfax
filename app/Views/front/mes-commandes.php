<?php /** Variables : $client, $commandes */ use App\Models\Commande; ?>
<section class="container section pt-3">
    <h1 class="section__title">Mes commandes</h1>
    <?php if (!$commandes): ?>
        <div class="empty-state">
            <i class="bi bi-bag-heart"></i>
            <p>Vous n'avez pas encore passé de commande.</p>
            <a class="btn btn-souk" href="<?= e(url('/produits')) ?>">Découvrir le catalogue</a>
        </div>
    <?php else: ?>
        <div class="order-list">
            <?php foreach ($commandes as $c): ?>
                <a class="order-row" href="<?= e(url('/mes-commandes/' . (int) $c['id'])) ?>">
                    <span class="order-row__num"><?= e(Commande::numero($c)) ?></span>
                    <span class="order-row__date">Passée le <?= e(date('d/m/Y', strtotime($c['created_at']))) ?>, <?= (int) $c['nb_articles'] ?> article(s)</span>
                    <span class="order-row__status"><?php $statut = $c['statut']; require __DIR__ . '/../partials/statut.php'; ?></span>
                    <strong class="order-row__total"><?= e(prix($c['montant_total'])) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
