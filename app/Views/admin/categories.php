<?php /** Gestion des catégories — tout passe par l'API /api/categories (voir admin-categories.js). */ ?>
<div class="toolbar">
    <p class="text-muted-souk mb-0">Chaque produit appartient à une catégorie. Une catégorie qui contient des produits ne peut pas être supprimée.</p>
    <button class="btn btn-souk" type="button" id="btn-nouvelle-categorie"><i class="bi bi-plus-lg"></i> Nouvelle catégorie</button>
</div>

<div class="panel p-0">
    <div class="table-responsive">
        <table class="table souk-table align-middle mb-0">
            <thead>
            <tr><th>Code</th><th>Nom</th><th class="d-none d-md-table-cell">Description</th><th class="text-center">Produits</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody id="categories-body">
            <tr><td colspan="5" class="text-center text-muted-souk py-4">Chargement…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Formulaire (création et modification) dans une fenêtre modale -->
<div class="modal fade" id="modal-categorie" tabindex="-1" aria-labelledby="modal-categorie-titre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="form-categorie" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modal-categorie-titre">Nouvelle catégorie</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="mb-3">
                    <label class="form-label" for="cat-code">Code</label>
                    <input class="form-control text-uppercase" id="cat-code" name="code" maxlength="20" required placeholder="ex. POT">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cat-nom">Nom</label>
                    <input class="form-control" id="cat-nom" name="nom" maxlength="100" required>
                </div>
                <div>
                    <label class="form-label" for="cat-description">Description</label>
                    <textarea class="form-control" id="cat-description" name="description" rows="3" maxlength="2000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-souk">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
