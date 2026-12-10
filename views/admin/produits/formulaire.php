<?php
/** Création / modification d'un produit. */
$prixEuros = number_format(((int) ($produit['price_cents'] ?? 0)) / 100, 2, ',', ' ');
?>
<h1><?= $produit['id'] === '' ? 'Nouveau produit' : 'Modifier « ' . e($produit['name']) . ' »' ?></h1>

<?php if (is_array($erreurs) && $erreurs !== []): ?>
    <ul class="message message-erreur" data-testid="liste-erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li data-testid="message-erreur"><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" class="formulaire formulaire-large" data-testid="form-produit">
    <?= $csrfField ?>
    <label>
        <span>Référence (SKU)</span>
        <input type="text" name="sku" value="<?= e($produit['sku']) ?>" required data-testid="champ-sku">
    </label>
    <label>
        <span>Nom</span>
        <input type="text" name="name" value="<?= e($produit['name']) ?>" required minlength="3" data-testid="champ-nom-produit">
    </label>
    <label>
        <span>Description</span>
        <textarea name="description" rows="4" data-testid="champ-description"><?= e($produit['description']) ?></textarea>
    </label>
    <label>
        <span>Prix (€, virgule acceptée)</span>
        <input type="text" name="prix" value="<?= e($prixEuros) ?>" required data-testid="champ-prix">
    </label>
    <label>
        <span>Stock</span>
        <input type="number" name="stock" value="<?= (int) $produit['stock'] ?>" min="0" required data-testid="champ-stock">
    </label>
    <label>
        <span>Catégorie</span>
        <input type="text" name="category" value="<?= e($produit['category']) ?>" required data-testid="champ-categorie-produit">
    </label>
    <label class="case">
        <input type="checkbox" name="active" value="1" <?= ($produit['active'] ?? true) ? 'checked' : '' ?> data-testid="champ-actif">
        <span>Produit visible dans le catalogue</span>
    </label>
    <button type="submit" class="bouton" data-testid="bouton-enregistrer-produit">Enregistrer</button>
    <a class="bouton bouton-secondaire" href="<?= u('/admin/produits') ?>">Annuler</a>
</form>
