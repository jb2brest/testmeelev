<?php
/**
 * Catalogue public.
 *
 * ATTENTION (défaut planté D6) : $analytics->soldQuantity() est appelé pour
 * chaque produit affiché, et chaque appel relit tout le fichier JSON.
 */
?>
<h1>Catalogue</h1>

<form class="barre-filtres" method="get" action="<?= u('/produits') ?>" data-testid="form-filtres">
    <label>
        <span>Recherche</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, description, référence…" data-testid="champ-recherche">
    </label>
    <label>
        <span>Catégorie</span>
        <select name="categorie" data-testid="champ-categorie">
            <option value="">Toutes</option>
            <?php foreach ($categories as $nomCategorie): ?>
                <option value="<?= e($nomCategorie) ?>" <?= $nomCategorie === $categorie ? 'selected' : '' ?>>
                    <?= e($nomCategorie) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>
        <span>Tri</span>
        <select name="tri" data-testid="champ-tri">
            <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom (A→Z)</option>
            <option value="prix_croissant" <?= $tri === 'prix_croissant' ? 'selected' : '' ?>>Prix croissant</option>
            <option value="prix_decroissant" <?= $tri === 'prix_decroissant' ? 'selected' : '' ?>>Prix décroissant</option>
        </select>
    </label>
    <button type="submit" class="bouton" data-testid="bouton-filtrer">Filtrer</button>
</form>

<p class="resultat-compteur" data-testid="compteur-produits">
    <?= count($produits) ?> produit<?= count($produits) > 1 ? 's' : '' ?> trouvé<?= count($produits) > 1 ? 's' : '' ?>
</p>

<?php if ($produits === []): ?>
    <p class="vide" data-testid="aucun-produit">
        Aucun produit ne correspond à votre recherche. Essayez un autre mot-clé ou retirez les filtres.
    </p>
<?php else: ?>
    <ul class="grille-produits" data-testid="liste-produits">
        <?php foreach ($produits as $produit): ?>
            <?php
            $vendus = $analytics->soldQuantity((string) $produit['id']);
            $stock = (int) $produit['stock'];
            ?>
            <li class="carte-produit" data-testid="carte-produit" data-produit-id="<?= e($produit['id']) ?>">
                <a href="<?= u('/produit/' . $produit['id']) ?>" class="carte-lien">
                    <span class="vignette" aria-hidden="true"><?= e(mb_substr((string) $produit['name'], 0, 1)) ?></span>
                    <span class="carte-titre" data-testid="nom-produit"><?= e($produit['name']) ?></span>
                </a>
                <span class="carte-categorie"><?= e($produit['category']) ?> · réf. <?= e($produit['sku']) ?></span>
                <span class="carte-prix" data-testid="prix-produit"><?= e(money((int) $produit['price_cents'])) ?></span>
                <span class="carte-stock <?= $stock > 0 ? 'en-stock' : 'rupture' ?>">
                    <?= $stock > 0 ? $stock . ' en stock' : 'Rupture de stock' ?>
                </span>
                <span class="carte-vendus"><?= $vendus ?> vendu<?= $vendus > 1 ? 's' : '' ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
