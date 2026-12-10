<?php
/** Liste des produits (administration). */
?>
<h1>Produits</h1>

<p class="raccourcis">
    <a class="bouton" href="<?= u('/admin/produits/nouveau') ?>" data-testid="lien-nouveau-produit">Nouveau produit</a>
    <a class="bouton bouton-secondaire" href="<?= u('/admin') ?>">Retour au tableau de bord</a>
</p>

<table class="tableau" data-testid="table-produits-admin">
    <thead>
    <tr>
        <th scope="col">Référence</th>
        <th scope="col">Nom</th>
        <th scope="col">Catégorie</th>
        <th scope="col">Prix</th>
        <th scope="col">Stock</th>
        <th scope="col">État</th>
        <th scope="col">Actions</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($produits as $produit): ?>
        <tr data-testid="ligne-produit-admin" data-produit-id="<?= e($produit['id']) ?>">
            <td><code><?= e($produit['sku']) ?></code></td>
            <td><?= e($produit['name']) ?></td>
            <td><?= e($produit['category']) ?></td>
            <td><?= e(money((int) $produit['price_cents'])) ?></td>
            <td><?= (int) $produit['stock'] ?></td>
            <td><?= ($produit['active'] ?? true) ? 'Actif' : 'Inactif' ?></td>
            <td class="cellule-actions">
                <a class="bouton bouton-secondaire" href="<?= u('/admin/produits/' . $produit['id'] . '/edition') ?>" data-testid="lien-editer-produit">Modifier</a>
                <form method="post" action="<?= u('/admin/produits/' . $produit['id'] . '/supprimer') ?>" class="formulaire-mini" data-testid="form-supprimer-produit">
                    <?= $csrfField ?>
                    <button type="submit" class="bouton bouton-danger">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
