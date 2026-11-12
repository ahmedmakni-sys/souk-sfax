<?php /** Gestion des produits via l'API (admin-produits.js). Variables : $categories */ ?>
<div class="toolbar">
    <form class="toolbar__filters" id="filtres-produits" role="search">
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-search"></i></span>
            <input class="form-control" type="search" name="q" placeholder="Référence ou désignation…" aria-label="Rechercher">
        </div>
        <select class="form-select" name="categorie" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"><?= e($c['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <button class="btn btn-souk" type="button" id="btn-nouveau-produit"><i class="bi bi-plus-lg"></i> Nouveau produit</button>
</div>

<div class="panel p-0">
    <div class="table-responsive">
        <table class="table souk-table align-middle mb-0">
            <thead>
            <tr>
                <th style="width:64px">Photo</th><th>Produit</th><th class="d-none d-lg-table-cell">Catégorie</th>
                <th class="text-end">Prix</th><th class="text-center">Stock</th><th class="text-center">État</th><th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody id="produits-body">
            <tr><td colspan="7" class="text-center text-muted-souk py-4">Chargement…</td></tr>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top" id="produits-pagination"></div>
</div>

<div class="modal fade" id="modal-produit" tabindex="-1" aria-labelledby="modal-produit-titre" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" id="form-produit" novalidate enctype="multipart/form-data">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="modal-produit-titre">Nouveau produit</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="p-reference">Référence</label>
                        <input class="form-control text-uppercase" id="p-reference" name="reference" maxlength="30" required placeholder="POT-005">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="p-designation">Désignation</label>
                        <input class="form-control" id="p-designation" name="designation" maxlength="150" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="p-description">Description</label>
                        <textarea class="form-control" id="p-description" name="description" rows="3" maxlength="5000"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="p-categorie">Catégorie</label>
                        <select class="form-select" id="p-categorie" name="categorie_id" required>
                            <option value="">Choisir…</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= e($c['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="p-prix">Prix (DT)</label>
                        <input class="form-control" id="p-prix" name="prix" type="number" step="0.001" min="0.001" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="p-stock">Quantité en stock</label>
                        <input class="form-control" id="p-stock" name="quantite_stock" type="number" step="1" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="p-disponible" name="disponible" checked>
                            <label class="form-check-label" for="p-disponible">Disponible à la vente</label>
                        </div>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="p-promo" name="en_promotion">
                            <label class="form-check-label" for="p-promo">En promotion</label>
                        </div>
                    </div>
                    <div class="col-md-6" id="bloc-prix-promo" hidden>
                        <label class="form-label" for="p-prix-promo">Prix promo (DT)</label>
                        <input class="form-control" id="p-prix-promo" name="prix_promo" type="number" step="0.001" min="0.001">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="p-photo">Photo <span class="text-muted-souk fw-normal">(JPG, PNG ou WebP, 2 Mo max.)</span></label>
                        <div class="photo-field">
                            <img id="p-photo-apercu" alt="Aperçu de la photo" hidden>
                            <input class="form-control" id="p-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-souk">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
