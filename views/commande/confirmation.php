<?php
/** Confirmation / détail d'une commande. */
$statut = (string) $commande['status'];
?>
<nav class="fil-ariane" aria-label="Fil d’Ariane">
    <a href="<?= u('/mes-commandes') ?>">Mes commandes</a> › <span><?= e($commande['ref']) ?></span>
</nav>

<h1>Commande <?= e($commande['ref']) ?></h1>

<p class="ligne-statut">
    Statut : <span class="<?= e(status_class($statut)) ?>" data-testid="statut-commande"><?= e(status_label($statut)) ?></span>
    <?php if ($commande['tracking_number'] !== null): ?>
        · Suivi : <code data-testid="numero-suivi"><?= e($commande['tracking_number']) ?></code>
    <?php endif; ?>
</p>

<?php if ($statut === 'annulee'): ?>
    <p class="message message-erreur" data-testid="commande-annulee">
        Le paiement n’a pas abouti : la commande a été annulée. Aucun montant n’a été débité.
    </p>
<?php endif; ?>

<table class="tableau" data-testid="table-commande">
    <thead>
    <tr>
        <th scope="col">Référence</th>
        <th scope="col">Produit</th>
        <th scope="col">Prix unitaire</th>
        <th scope="col">Quantité</th>
        <th scope="col">Total HT</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($commande['items'] as $item): ?>
        <tr>
            <td><code><?= e($item['sku']) ?></code></td>
            <td><?= e($item['name']) ?></td>
            <td><?= e(money((int) $item['unit_price_cents'])) ?></td>
            <td><?= (int) $item['qty'] ?></td>
            <td><?= e(money((int) $item['unit_price_cents'] * (int) $item['qty'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
    <tr>
        <th scope="row" colspan="4">Total HT</th>
        <td data-testid="commande-ht"><?= e(money((int) $commande['total_ht_cents'])) ?></td>
    </tr>
    <tr>
        <th scope="row" colspan="4">TVA</th>
        <td data-testid="commande-tva"><?= e(money((int) $commande['tva_cents'])) ?></td>
    </tr>
    <tr>
        <th scope="row" colspan="4">Total TTC</th>
        <td data-testid="commande-ttc"><?= e(money((int) $commande['total_ttc_cents'])) ?></td>
    </tr>
    </tfoot>
</table>

<div class="deux-colonnes">
    <section>
        <h2>Livraison</h2>
        <p class="adresse">
            <?= e($commande['shipping']['name']) ?><br>
            <?= e($commande['shipping']['address']) ?><br>
            <?= e($commande['shipping']['zip']) ?> <?= e($commande['shipping']['city']) ?><br>
            <?= e($commande['shipping']['country'] ?? 'France') ?>
        </p>
    </section>
    <section>
        <h2>Informations</h2>
        <p>Date : <?= e(substr((string) $commande['created_at'], 0, 10)) ?></p>
        <p>Client : <?= e($commande['customer_email']) ?></p>
        <?php if ($commande['paid_at'] !== null): ?>
            <p>Payée le : <?= e(substr((string) $commande['paid_at'], 0, 16)) ?></p>
        <?php endif; ?>
    </section>
</div>

<p><a class="bouton bouton-secondaire" href="<?= u('/produits') ?>">Continuer mes achats</a></p>
