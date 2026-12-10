<?php
/** Création d'un compte client. */
?>
<section class="panneau-etroit">
    <h1>Créer un compte client</h1>
    <p class="sous-titre">Un compte client suffit pour commander. Les comptes administrateur, comptable et expéditeur sont fournis pour les TP.</p>

    <?php if (is_array($erreurs) && $erreurs !== []): ?>
        <ul class="message message-erreur" data-testid="liste-erreurs">
            <?php foreach ($erreurs as $erreur): ?>
                <li data-testid="message-erreur"><?= e($erreur) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="<?= u('/inscription') ?>" class="formulaire" data-testid="form-inscription">
        <?= $csrfField ?>
        <label>
            <span>Nom complet</span>
            <input type="text" name="name" value="<?= e($name) ?>" required minlength="2" data-testid="champ-nom">
        </label>
        <label>
            <span>Adresse e-mail</span>
            <input type="email" name="email" value="<?= e($email) ?>" required data-testid="champ-email">
        </label>
        <label>
            <span>Mot de passe (8 caractères minimum)</span>
            <input type="password" name="password" required minlength="8" data-testid="champ-mot-de-passe">
        </label>
        <label>
            <span>Confirmer le mot de passe</span>
            <input type="password" name="password_confirmation" required minlength="8" data-testid="champ-confirmation">
        </label>
        <button type="submit" class="bouton" data-testid="bouton-inscription">Créer mon compte</button>
    </form>

    <p class="lien-secondaire">Déjà inscrit ? <a href="<?= u('/connexion') ?>">Se connecter</a></p>
</section>
