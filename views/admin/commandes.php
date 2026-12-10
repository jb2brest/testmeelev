<?php
/** Suivi de toutes les commandes. */
use TestMe\Repository\OrderRepository;
?>
<h1>Commandes</h1>

<p class="raccourcis"><a class="bouton bouton-secondaire" href="<?= u('/admin') ?>">Retour au tableau de bord</a></p>

<table class="tableau" data-testid="table-commandes-admin">
    <thead>
    <tr>
        <th scope="col">Référence</th>
        <th scope="col">Client</th>
        <th scope="col">Date</th>
        <th scope="col">Total TTC</th>
        <th scope="col">Statut</th>
        <th scope="col">Changer le statut</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($commandes as $commande): ?>
        <tr data-testid="ligne-commande-admin" data-ref="<?= e($commande['ref']) ?>">
            <td><a href="<?= u('/commande/' . $commande['ref']) ?>"><?= e($commande['ref']) ?></a></td>
            <td><?= e($commande['customer_email']) ?></td>
            <td><?= e(substr((string) $commande['created_at'], 0, 10)) ?></td>
            <td><?= e(money((int) $commande['total_ttc_cents'])) ?></td>
            <td><span class="<?= e(status_class((string) $commande['status'])) ?>"><?= e(status_label((string) $commande['status'])) ?></span></td>
            <td>
                <?php if ($commande['status'] !== OrderRepository::STATUS_CANCELLED): ?>
                    <form method="post" action="<?= u('/admin/commandes/' . $commande['ref'] . '/statut') ?>" class="formulaire-mini" data-testid="form-statut-commande">
                        <?= $csrfField ?>
                        <select name="statut" aria-label="Nouveau statut">
                            <?php foreach (OrderRepository::statuses() as $valeur => $libelle): ?>
                                <option value="<?= e($valeur) ?>" <?= $valeur === $commande['status'] ? 'selected' : '' ?>><?= e($libelle) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bouton bouton-secondaire">Appliquer</button>
                    </form>
                <?php else: ?>
                    <em>Annulée</em>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
