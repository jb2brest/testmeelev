<?php
/** Page d'accueil : présentation et produits mis en avant. */
?>
<section class="hero">
    <div>
        <h1>Bienvenue sur Test&nbsp;Me</h1>
        <p class="sous-titre">
            Portail d’achat en ligne fictif : parcourez librement le catalogue,
            créez un compte client et simulez un paiement.
        </p>
        <p class="actions-hero">
            <a class="bouton" href="<?= u('/produits') ?>" data-testid="cta-catalogue">Voir le catalogue</a>
            <?php if (!is_array($user)): ?>
                <a class="bouton bouton-secondaire" href="<?= u('/inscription') ?>" data-testid="cta-inscription">Créer un compte</a>
            <?php endif; ?>
        </p>
    </div>
    <div class="hero-chiffres">
        <p><strong><?= (int) $totalProduits ?></strong> produits en catalogue</p>
        <p><strong><?= count($categories) ?></strong> catégories</p>
    </div>
</section>

<?php if (is_array($commandesRecentes) && $commandesRecentes !== []): ?>
    <section class="bloc">
        <h2>Vos dernières commandes</h2>
        <ul class="liste-commandes">
            <?php foreach (array_slice($commandesRecentes, 0, 3) as $commande): ?>
                <li>
                    <a href="<?= u('/commande/' . $commande['ref']) ?>"><?= e($commande['ref']) ?></a>
                    — <?= e(status_label($commande['status'])) ?> — <?= e(money((int) $commande['total_ttc_cents'])) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="bloc">
    <h2>Produits mis en avant</h2>
    <ul class="grille-produits" data-testid="liste-produits-accueil">
        <?php foreach ($produits as $produit): ?>
            <li class="carte-produit" data-testid="carte-produit" data-produit-id="<?= e($produit['id']) ?>">
                <a href="<?= u('/produit/' . $produit['id']) ?>" class="carte-lien">
                    <span class="vignette" aria-hidden="true"><?= e(mb_substr($produit['name'], 0, 1)) ?></span>
                    <span class="carte-titre"><?= e($produit['name']) ?></span>
                </a>
                <span class="carte-categorie"><?= e($produit['category']) ?></span>
                <span class="carte-prix"><?= e(money((int) $produit['price_cents'])) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
