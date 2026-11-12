<?php
/**
 * Frise de suivi d'une commande. Variable : $commande (avec 'historique').
 * Étapes : en attente → validée → expédiée → livrée (ou annulée).
 */
use App\Models\Commande;

$dates = [];
foreach ($commande['historique'] as $h) {
    $dates[$h['nouveau_statut']] = $h['created_at'];
}
$etapes = ['en_attente', 'validee', 'expediee', 'livree'];
$annulee = $commande['statut'] === 'annulee';
$position = array_search($commande['statut'], $etapes, true);
?>
<ol class="timeline<?= $annulee ? ' timeline--cancelled' : '' ?>">
    <?php foreach ($etapes as $i => $etape):
        $fait = isset($dates[$etape]);
        $courant = !$annulee && $position === $i; ?>
        <li class="timeline__step<?= $fait ? ' is-done' : '' ?><?= $courant ? ' is-current' : '' ?>">
            <span class="timeline__dot" aria-hidden="true"></span>
            <span class="timeline__label"><?= e(Commande::libelle($etape)) ?></span>
            <?php if ($fait): ?><time class="timeline__date"><?= e(date('d/m/Y H:i', strtotime($dates[$etape]))) ?></time><?php endif; ?>
        </li>
    <?php endforeach; ?>
    <?php if ($annulee): ?>
        <li class="timeline__step is-done is-cancel">
            <span class="timeline__dot" aria-hidden="true"></span>
            <span class="timeline__label">Annulée</span>
            <time class="timeline__date"><?= e(date('d/m/Y H:i', strtotime($dates['annulee']))) ?></time>
        </li>
    <?php endif; ?>
</ol>
