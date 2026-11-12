<?php /** Variables : $old, $erreur */ ?>
<div class="auth-card">
    <div class="auth-card__band" aria-hidden="true"></div>
    <a class="souk-brand mb-3" href="<?= e(url('/')) ?>"><span class="souk-brand__mark" aria-hidden="true"></span><span>Souk <em>Sfax</em></span></a>
    <h1 class="auth-card__title">Espace administrateur</h1>

    <?php if ($erreur): ?>
        <div class="alert alert-danger souk-alert" role="alert"><i class="bi bi-x-octagon"></i> <span><?= e($erreur) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/admin/connexion')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Adresse e-mail</label>
            <input class="form-control" type="email" id="email" name="email" required autocomplete="username"
                   value="<?= e($old['email'] ?? '') ?>" autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="mot_de_passe">Mot de passe</label>
            <input class="form-control" type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
        </div>
        <button class="btn btn-souk w-100" type="submit">Se connecter</button>
    </form>
</div>
