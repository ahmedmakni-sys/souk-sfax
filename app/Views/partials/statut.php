<?php /** Badge de statut. Variable : $statut */ use App\Models\Commande; ?>
<span class="status status--<?= e($statut) ?>"><?= e(Commande::libelle($statut)) ?></span>
