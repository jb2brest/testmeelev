<?php
/** Historique des commandes du client connecté. */
?>
<h1>Mes commandes</h1>

<?php if ($commandes === []): ?>
    <p class="vide" data-testid="aucune-commande">
        Vous n’avez encore passé aucune commande. <a href="<?= u('/produits') ?>">Découvrir le catalogue</a>
    </p>
<?php else: ?>
    <table class="tableau" data-testid="table-mes-commandes">
        <thead>
        <tr>
            <th scope="col">Référence</th>
            <th scope="col">Date</th>
            <th scope="col">Articles</th>
            <th scope="col">Total TTC</th>
            <th scope="col">Statut</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr data-testid="ligne-commande" data-ref="<?= e($commande['ref']) ?>">
                <td><a href="<?= u('/commande/' . $commande['ref']) ?>"><?= e($commande['ref']) ?></a></td>
                <td><?= e(substr((string) $commande['created_at'], 0, 10)) ?></td>
                <td><?= count($commande['items']) ?></td>
                <td><?= e(money((int) $commande['total_ttc_cents'])) ?></td>
                <td><span class="<?= e(status_class((string) $commande['status'])) ?>"><?= e(status_label((string) $commande['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
