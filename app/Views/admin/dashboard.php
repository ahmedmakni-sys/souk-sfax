<?php /** Variables : $admin, $stats, $stockFaible */ ?>
<div class="row g-3 mb-4">
    <?php foreach ([
        ['produits', 'Produits', 'box-seam', 'terracotta'],
        ['categories', 'Catégories', 'tags', 'olive'],
        ['en_attente', 'Commandes en attente', 'hourglass-split', 'blue'],
        ['clients', 'Clients', 'people', 'ink'],
    ] as [$key, $label, $icon, $tone]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card stat-card--<?= e($tone) ?>">
                <i class="bi bi-<?= e($icon) ?>"></i>
                <div>
                    <div class="stat-card__value"><?= (int) $stats[$key] ?></div>
                    <div class="stat-card__label"><?= e($label) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel">
    <h2 class="panel__title"><i class="bi bi-exclamation-triangle"></i> Stock faible (≤ 5)</h2>
    <?php if (!$stockFaible): ?>
        <p class="text-muted-souk mb-0">Aucun produit en stock faible.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table souk-table mb-0">
                <thead><tr><th>Référence</th><th>Désignation</th><th class="text-end">Stock</th></tr></thead>
                <tbody>
                <?php foreach ($stockFaible as $p): ?>
                    <tr>
                        <td><code><?= e($p['reference']) ?></code></td>
                        <td><?= e($p['designation']) ?></td>
                        <td class="text-end"><span class="badge <?= (int) $p['quantite_stock'] === 0 ? 'badge-rupture' : 'badge-faible' ?>"><?= (int) $p['quantite_stock'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
