<?php /** Détail d'une commande + actions : admin-commande.js. Variable : $id */ ?>
<a class="small d-inline-block mb-3" href="<?= e(url('/admin/commandes')) ?>"><i class="bi bi-arrow-left"></i> Toutes les commandes</a>
<div id="commande" data-id="<?= (int) $id ?>"><p class="text-muted-souk">Chargement…</p></div>

<div class="modal fade" id="modal-valider" tabindex="-1" aria-labelledby="modal-valider-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="form-valider" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modal-valider-titre">Valider la commande</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p>Le client recevra un e-mail de confirmation avec cette date de livraison.</p>
                <label class="form-label" for="v-date">Date de livraison prévue</label>
                <input class="form-control" type="date" id="v-date" name="date_livraison_prevue" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-souk"><i class="bi bi-envelope-check"></i> Valider et prévenir le client</button>
            </div>
        </form>
    </div>
</div>
