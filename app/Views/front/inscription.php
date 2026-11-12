<?php
/** Variables : $old (valeurs déjà saisies), $erreurs (message par champ) */
$champ = function (string $name, string $label, string $type = 'text', string $autocomplete = '') use ($old, $erreurs): void {
    $invalid = isset($erreurs[$name]);
    ?>
    <label class="form-label" for="<?= e($name) ?>"><?= e($label) ?></label>
    <input class="form-control<?= $invalid ? ' is-invalid' : '' ?>" type="<?= e($type) ?>" id="<?= e($name) ?>" name="<?= e($name) ?>"
           value="<?= $type === 'password' ? '' : e((string) ($old[$name] ?? '')) ?>" <?= $autocomplete ? 'autocomplete="' . e($autocomplete) . '"' : '' ?> required>
    <?php if ($invalid): ?><div class="invalid-feedback"><?= e($erreurs[$name]) ?></div><?php endif;
};
?>
<section class="container auth-wrap">
    <div class="auth-card auth-card--wide">
        <div class="auth-card__band" aria-hidden="true"></div>
        <h1 class="auth-card__title">Créer un compte</h1>
        <p class="text-muted-souk">Votre adresse sera proposée automatiquement lors de vos commandes.</p>

        <?php if ($erreurs): ?>
            <div class="alert alert-danger souk-alert" role="alert"><i class="bi bi-x-octagon"></i> <span>Merci de corriger les champs indiqués.</span></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/inscription')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($redirect ?? '') ?>">
            <div class="row g-3">
                <div class="col-sm-6"><?php $champ('prenom', 'Prénom', 'text', 'given-name'); ?></div>
                <div class="col-sm-6"><?php $champ('nom', 'Nom', 'text', 'family-name'); ?></div>
                <div class="col-sm-6"><?php $champ('email', 'Adresse e-mail', 'email', 'email'); ?></div>
                <div class="col-sm-6"><?php $champ('telephone', 'Téléphone', 'tel', 'tel'); ?></div>
                <div class="col-sm-8"><?php $champ('adresse', 'Adresse de livraison', 'text', 'street-address'); ?></div>
                <div class="col-sm-4"><?php $champ('ville', 'Ville', 'text', 'address-level2'); ?></div>
                <div class="col-sm-6"><?php $champ('mot_de_passe', 'Mot de passe (8 caractères min.)', 'password', 'new-password'); ?></div>
                <div class="col-sm-6"><?php $champ('confirmation', 'Confirmer le mot de passe', 'password', 'new-password'); ?></div>
            </div>
            <button class="btn btn-souk w-100 mt-4" type="submit">Créer mon compte</button>
        </form>
        <p class="auth-card__alt">Déjà client ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
    </div>
</section>
