<?php
/** Contenu du panier. */
?>
<h1>Mon panier</h1>

<?php if ($lignes === []): ?>
    <p class="vide" data-testid="panier-vide">
        Votre panier est vide. <a href="<?= u('/produits') ?>">Parcourir le catalogue</a>
    </p>
<?php else: ?>
    <?php if ($problemesStock !== []): ?>
        <ul class="message message-erreur" data-testid="alertes-stock">
            <?php foreach ($problemesStock as $probleme): ?>
                <li>
                    <strong><?= e($probleme['product']['name']) ?></strong> :
                    <?= (int) $probleme['qty'] ?> demandé(s) pour <?= (int) $probleme['stock'] ?> en stock.
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <table class="tableau" data-testid="table-panier">
        <thead>
        <tr>
            <th scope="col">Produit</th>
            <th scope="col">Prix unitaire</th>
            <th scope="col">Quantité</th>
            <th scope="col">Total HT</th>
            <th scope="col">Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $ligne): ?>
            <tr data-testid="ligne-panier" data-produit-id="<?= e($ligne['product']['id']) ?>">
                <td><a href="<?= u('/produit/' . $ligne['product']['id']) ?>"><?= e($ligne['product']['name']) ?></a></td>
                <td><?= e(money($ligne['unit_price_cents'])) ?></td>
                <td>
                    <form method="post" action="<?= u('/panier/modifier') ?>" class="formulaire-mini" data-testid="form-modifier-ligne">
                        <?= $csrfField ?>
                        <input type="hidden" name="product_id" value="<?= e($ligne['product']['id']) ?>">
                        <input type="number" name="quantite" value="<?= (int) $ligne['qty'] ?>" min="0" aria-label="Quantité">
                        <button type="submit" class="bouton bouton-secondaire" data-testid="bouton-maj-quantite">Mettre à jour</button>
                    </form>
                </td>
                <td><?= e(money($ligne['line_ht_cents'])) ?></td>
                <td>
                    <form method="post" action="<?= u('/panier/supprimer') ?>" class="formulaire-mini">
                        <?= $csrfField ?>
                        <input type="hidden" name="product_id" value="<?= e($ligne['product']['id']) ?>">
                        <button type="submit" class="bouton bouton-danger" data-testid="bouton-supprimer-article">Retirer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr>
            <th scope="row" colspan="3">Total HT</th>
            <td colspan="2" data-testid="total-ht"><?= e(money($totaux['ht'])) ?></td>
        </tr>
        <tr>
            <th scope="row" colspan="3">TVA (<?= (int) round(\TestMe\Domain\Pricing::TVA_RATE * 100) ?> %)</th>
            <td colspan="2" data-testid="total-tva"><?= e(money($totaux['tva'])) ?></td>
        </tr>
        <tr>
            <th scope="row" colspan="3">Total TTC</th>
            <td colspan="2" data-testid="total-ttc"><?= e(money($totaux['ttc'])) ?></td>
        </tr>
        </tfoot>
    </table>

    <p class="resultat-compteur"><?= (int) $nbArticles ?> article(s) dans le panier.</p>

    <div class="actions-panier">
        <form method="post" action="<?= u('/panier/vider') ?>">
            <?= $csrfField ?>
            <button type="submit" class="bouton bouton-secondaire" data-testid="bouton-vider-panier">Vider le panier</button>
        </form>
        <a class="bouton" href="<?= u('/commande') ?>" data-testid="bouton-passer-commande">Passer la commande</a>
    </div>
<?php endif; ?>
