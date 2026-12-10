<?php
/**
 * Gabarit commun à toutes les pages.
 *
 * Variables disponibles : $content, $title, $user, $flash, $csrfField, $path.
 */

use TestMe\Domain\PaymentGateway;

$role = $user['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <link rel="stylesheet" href="<?= u('/assets/style.css') ?>">
</head>
<body>
<a class="lien-evitement" href="#contenu">Aller au contenu principal</a>

<header class="entete">
    <div class="entete-contenu">
        <a class="marque" href="<?= u('/') ?>" data-testid="lien-accueil">
            <span class="marque-logo" aria-hidden="true">TM</span>
            <span>Test&nbsp;Me</span>
        </a>

        <nav class="navigation" aria-label="Navigation principale">
            <a href="<?= u('/') ?>" class="<?= $path === '/' ? 'actif' : '' ?>" data-testid="nav-accueil">Accueil</a>
            <a href="<?= u('/produits') ?>" class="<?= str_starts_with($path, '/produit') ? 'actif' : '' ?>" data-testid="nav-produits">Catalogue</a>

            <?php if ($role === 'client'): ?>
                <a href="<?= u('/mes-commandes') ?>" data-testid="nav-mes-commandes">Mes commandes</a>
                <a href="<?= u('/panier') ?>" data-testid="nav-panier">Panier</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="<?= u('/admin') ?>" data-testid="nav-admin">Administration</a>
            <?php elseif ($role === 'comptable'): ?>
                <a href="<?= u('/comptabilite') ?>" data-testid="nav-comptabilite">Comptabilité</a>
            <?php elseif ($role === 'expediteur'): ?>
                <a href="<?= u('/expedition') ?>" data-testid="nav-expedition">Expéditions</a>
            <?php endif; ?>
        </nav>

        <div class="compte">
            <?php if (is_array($user)): ?>
                <span class="badge-role" data-testid="role-utilisateur"><?= e($role) ?></span>
                <span class="nom-utilisateur" data-testid="nom-utilisateur"><?= e($user['name']) ?></span>
                <form method="post" action="<?= u('/deconnexion') ?>" class="en-ligne">
                    <?= $csrfField ?>
                    <button type="submit" class="bouton bouton-secondaire" data-testid="deconnexion">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="bouton bouton-secondaire" href="<?= u('/connexion') ?>" data-testid="nav-connexion">Connexion</a>
                <a class="bouton" href="<?= u('/inscription') ?>" data-testid="nav-inscription">Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if (is_array($flash) && $flash !== []): ?>
    <div class="messages">
        <?php foreach ($flash as $message): ?>
            <p class="message message-<?= e($message['type']) ?>" data-testid="flash"><?= e($message['message']) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="contenu" class="contenu">
    <?= $content ?>
</main>

<footer class="pied">
    <p>
        <strong>Test Me</strong> — application factice dédiée aux travaux pratiques de test logiciel.
        Aucun paiement réel n’est effectué. Cartes de test :
        <code><?= e(PaymentGateway::CARD_ACCEPTED) ?></code> (acceptée) et
        <code><?= e(PaymentGateway::CARD_DECLINED) ?></code> (refusée).
    </p>
    <p class="pied-version">Norme ISO/IEC 25010 — qualité du produit logiciel</p>
</footer>
</body>
</html>
