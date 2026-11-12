<?php /** Variables : $redirect, $old, $erreur */ ?>
<section class="container auth-wrap">
    <div class="auth-card">
        <div class="auth-card__band" aria-hidden="true"></div>
        <h1 class="auth-card__title">Connexion</h1>
        <p class="text-muted-souk">Accédez à votre compte pour passer commande et suivre vos livraisons.</p>

        <?php if ($erreur): ?>
            <div class="alert alert-danger souk-alert" role="alert"><i class="bi bi-x-octagon"></i> <span><?= e($erreur) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/connexion')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
            <div class="mb-3">
                <label class="form-label" for="email">Adresse e-mail</label>
                <input class="form-control" type="email" id="email" name="email" required autocomplete="email"
                       value="<?= e($old['email'] ?? '') ?>" autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label" for="mot_de_passe">Mot de passe</label>
                <input class="form-control" type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
            </div>
            <button class="btn btn-souk w-100" type="submit">Se connecter</button>
        </form>
        <p class="auth-card__alt">Pas encore de compte ? <a href="<?= e(url('/inscription' . ($redirect ? '?redirect=' . rawurlencode($redirect) : ''))) ?>">Créer un compte</a></p>
    </div>
</section>
