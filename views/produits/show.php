<?php
/** Fiche produit + ajout au panier. */
$stock = (int) $produit['stock'];
$vendus = $analytics->soldQuantity((string) $produit['id']);
?>
<nav class="fil-ariane" aria-label="Fil d’Ariane">
    <a href="<?= u('/produits') ?>">Catalogue</a> › <span><?= e($produit['name']) ?></span>
</nav>

<article class="fiche-produit" data-testid="fiche-produit" data-produit-id="<?= e($produit['id']) ?>">
    <div class="fiche-visuel" aria-hidden="true"><?= e(mb_substr((string) $produit['name'], 0, 1)) ?></div>
    <div class="fiche-infos">
        <h1 data-testid="titre-produit"><?= e($produit['name']) ?></h1>
        <p class="fiche-meta">
            Référence <code><?= e($produit['sku']) ?></code> · Catégorie <?= e($produit['category']) ?>
        </p>
        <p class="fiche-prix" data-testid="prix-produit"><?= e(money((int) $produit['price_cents'])) ?></p>
        <p class="fiche-description"><?= e($produit['description']) ?></p>
        <p class="fiche-stock <?= $stock > 0 ? 'en-stock' : 'rupture' ?>" data-testid="stock-produit">
            <?= $stock > 0 ? $stock . ' unité(s) disponible(s)' : 'Produit en rupture de stock' ?>
        </p>
        <p class="fiche-vendus"><?= $vendus ?> exemplaire<?= $vendus > 1 ? 's' : '' ?> déjà vendu<?= $vendus > 1 ? 's' : '' ?></p>

        <?php if (is_array($user)): ?>
            <form method="post" action="<?= u('/panier/ajouter') ?>" class="formulaire-ajout" data-testid="form-ajout-panier">
                <?= $csrfField ?>
                <input type="hidden" name="product_id" value="<?= e($produit['id']) ?>">
                <label>
                    <span>Quantité</span>
                    <input type="number" name="quantite" value="1" min="1" max="<?= max(1, $stock) ?>" data-testid="champ-quantite">
                </label>
                <button type="submit" class="bouton" data-testid="ajouter-au-panier">Ajouter au panier</button>
            </form>
        <?php else: ?>
            <p class="invitation">
                <a href="<?= u('/connexion?suite=/produit/' . $produit['id']) ?>" data-testid="lien-connexion-achat">Connectez-vous</a>
                pour ajouter cet article à votre panier.
            </p>
        <?php endif; ?>
    </div>
</article>

<?php if ($similaires !== []): ?>
    <section class="bloc">
        <h2>Dans la même catégorie</h2>
        <ul class="grille-produits">
            <?php foreach ($similaires as $autre): ?>
                <li class="carte-produit">
                    <a href="<?= u('/produit/' . $autre['id']) ?>" class="carte-lien">
                        <span class="vignette" aria-hidden="true"><?= e(mb_substr((string) $autre['name'], 0, 1)) ?></span>
                        <span class="carte-titre"><?= e($autre['name']) ?></span>
                    </a>
                    <span class="carte-prix"><?= e(money((int) $autre['price_cents'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
