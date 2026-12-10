<?php
/** Page d'erreur générique. */
?>
<section class="panneau-etroit">
    <p class="code-erreur" data-testid="code-erreur">Erreur <?= (int) $status ?></p>
    <h1><?= e($titre) ?></h1>
    <p><?= e($message) ?></p>
    <p class="raccourcis">
        <a class="bouton" href="<?= u('/') ?>">Retour à l’accueil</a>
        <a class="bouton bouton-secondaire" href="<?= u('/produits') ?>">Voir le catalogue</a>
    </p>
</section>
