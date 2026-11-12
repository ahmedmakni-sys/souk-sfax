<?php /** Variables : $status, $message */ ?>
<section class="container section text-center error-page">
    <p class="error-page__code"><?= (int) $status ?></p>
    <h1 class="section__title"><?= e($message) ?></h1>
    <a class="btn btn-souk mt-3" href="<?= e(url('/')) ?>"><i class="bi bi-house"></i> Retour à l'accueil</a>
</section>
<?php if (!empty($debug)): /* uniquement si app.debug = true */ ?>
<section class="container mt-4"><pre class="panel small" style="white-space: pre-wrap"><?= e($debug) ?></pre></section>
<?php endif; ?>
