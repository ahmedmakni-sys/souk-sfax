<?php /** Variables : $categories. Page d'accueil complète en phase 4. */ ?>
<section class="hero">
    <div class="container"><div class="hero__inner">
        <p class="hero__kicker">Artisanat tunisien · de l'atelier à votre porte</p>
        <h1 class="hero__title">Le souk de Sfax,<br><em>chez vous.</em></h1>
        <p class="hero__lead">Poteries de Nabeul, mergoums de Gafsa, huile d'olive de Sfax, cuivre ciselé de la médina :
            des pièces faites main, choisies auprès des artisans.</p>
    </div></div>
</section>

<section class="container section">
    <h2 class="section__title">Nos univers</h2>
    <div class="row g-3">
        <?php foreach ($categories as $categorie): ?>
            <div class="col-sm-6 col-lg-4">
                <article class="cat-tile">
                    <span class="cat-tile__code"><?= e($categorie['code']) ?></span>
                    <h3 class="cat-tile__name"><?= e($categorie['nom']) ?></h3>
                    <p class="cat-tile__desc"><?= e($categorie['description']) ?></p>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
</section>
