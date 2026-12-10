<?php
/** Formulaire de connexion. */
?>
<section class="panneau-etroit">
    <h1>Connexion</h1>

    <?php if (($erreur ?? null) !== null): ?>
        <p class="message message-erreur" data-testid="message-erreur"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= u('/connexion') ?>" class="formulaire" data-testid="form-connexion">
        <?= $csrfField ?>
        <?php if (($suite ?? '') !== ''): ?>
            <input type="hidden" name="suite" value="<?= e($suite) ?>">
        <?php endif; ?>
        <label>
            <span>Adresse e-mail</span>
            <input type="email" name="email" value="<?= e($email ?? '') ?>" required autocomplete="username" data-testid="champ-email">
        </label>
        <label>
            <span>Mot de passe</span>
            <input type="password" name="password" required autocomplete="current-password" data-testid="champ-mot-de-passe">
        </label>
        <button type="submit" class="bouton" data-testid="bouton-connexion">Se connecter</button>
    </form>

    <section class="encart-comptes">
        <h2>Comptes de démonstration</h2>
        <ul>
            <li><strong>Client</strong> : client@testme.fr / Client123!</li>
            <li><strong>Administrateur</strong> : admin@testme.fr / Admin123!</li>
            <li><strong>Comptable</strong> : comptable@testme.fr / Compta123!</li>
            <li><strong>Expéditeur</strong> : expediteur@testme.fr / Exped123!</li>
        </ul>
        <p>Pas encore de compte ? <a href="<?= u('/inscription') ?>">Créer un compte client</a></p>
    </section>
</section>
