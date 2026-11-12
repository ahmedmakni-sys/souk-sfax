<?php
/** Affiche (une seule fois) les messages flash enregistrés avec Session::flash(). */
use App\Core\Session;

$icons = ['success' => 'check-circle', 'danger' => 'x-octagon', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'];
foreach (Session::pullFlashes() as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show souk-alert" role="alert">
        <i class="bi bi-<?= e($icons[$flash['type']] ?? 'info-circle') ?>"></i>
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endforeach;
