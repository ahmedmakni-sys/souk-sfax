<?php /** Variables : $categories, $filtres. La grille est remplie par catalogue.js (API /api/produits). */ ?>
<section class="container section pt-3">
    <div class="catalogue">
        <aside class="filters" id="filtres-panel">
            <form id="filtres" role="search" aria-label="Filtrer les produits">
                <div class="filters__head">
                    <h2 class="filters__title">Filtres</h2>
                    <button class="btn btn-link btn-sm p-0" type="reset" id="filtres-reset">Réinitialiser</button>
                </div>

                <label class="form-label" for="f-q">Mot-clé</label>
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input class="form-control" type="search" id="f-q" name="q" value="<?= e($filtres['q']) ?>" placeholder="tajine, kilim, harissa…">
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label">Catégorie</legend>
                    <label class="chip-radio"><input type="radio" name="categorie" value="" <?= $filtres['categorie'] === '' ? 'checked' : '' ?>><span>Toutes</span></label>
                    <?php foreach ($categories as $c): ?>
                        <label class="chip-radio">
                            <input type="radio" name="categorie" value="<?= (int) $c['id'] ?>" <?= $filtres['categorie'] === (string) $c['id'] ? 'checked' : '' ?>>
                            <span><?= e($c['nom']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="mb-3">
                    <legend class="form-label">Prix (DT)</legend>
                    <div class="d-flex gap-2 align-items-center">
                        <input class="form-control" type="number" name="min" min="0" step="1" placeholder="Min" value="<?= e($filtres['min']) ?>" aria-label="Prix minimum">
                        <span class="text-muted-souk">—</span>
                        <input class="form-control" type="number" name="max" min="0" step="1" placeholder="Max" value="<?= e($filtres['max']) ?>" aria-label="Prix maximum">
                    </div>
                </fieldset>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="f-promo" name="promo" value="1" <?= $filtres['promo'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="f-promo">Promotions uniquement</label>
                </div>
            </form>
        </aside>

        <div class="results">
            <div class="results__bar">
                <button class="btn btn-outline-souk btn-sm d-lg-none" type="button" id="toggle-filtres" aria-controls="filtres-panel" aria-expanded="false">
                    <i class="bi bi-sliders"></i> Filtres
                </button>
                <p class="results__count mb-0" id="resultats-nombre" aria-live="polite"></p>
                <select class="form-select form-select-sm results__sort" name="tri" form="filtres" aria-label="Trier par">
                    <?php foreach (['recent' => 'Nouveautés', 'prix_asc' => 'Prix croissant', 'prix_desc' => 'Prix décroissant', 'nom' => 'Nom (A → Z)'] as $v => $l): ?>
                        <option value="<?= e($v) ?>" <?= $filtres['tri'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="product-grid" id="grille" aria-busy="true"></div>
            <nav class="pager" id="pagination" aria-label="Pages"></nav>
        </div>
    </div>
</section>
