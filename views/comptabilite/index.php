<?php
/** Espace comptable : encaissements, TVA, rapprochement. */
?>
<h1>Comptabilité</h1>

<ul class="grille-kpi" data-testid="kpi-comptabilite">
    <li><span class="kpi-valeur" data-testid="kpi-encaisse"><?= e(money((int) $totalEncaisse)) ?></span><span class="kpi-libelle">encaissé TTC</span></li>
    <li><span class="kpi-valeur"><?= e(money((int) $totalHt)) ?></span><span class="kpi-libelle">chiffre d’affaires HT</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-tva-collectee"><?= e(money((int) $totalTva)) ?></span><span class="kpi-libelle">TVA collectée (20 %)</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-non-rapproches"><?= (int) $nonRapproches ?></span><span class="kpi-libelle">à rapprocher</span></li>
    <li><span class="kpi-valeur"><?= e(number_format($tauxRefus * 100, 1, ',', ' ')) ?> %</span><span class="kpi-libelle">taux de refus</span></li>
</ul>

<p class="raccourcis">
    <a class="bouton bouton-secondaire" href="<?= u('/comptabilite/export.csv') ?>" data-testid="lien-export-csv">Exporter en CSV</a>
</p>

<h2>Transactions</h2>
<table class="tableau" data-testid="table-paiements">
    <thead>
    <tr>
        <th scope="col">Commande</th>
        <th scope="col">Date</th>
        <th scope="col">Client</th>
        <th scope="col">Carte</th>
        <th scope="col">Montant</th>
        <th scope="col">Statut</th>
        <th scope="col">Rapprochement</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($paiements as $paiement): ?>
        <tr data-testid="ligne-paiement" data-paiement-id="<?= e($paiement['id']) ?>">
            <td><a href="<?= u('/commande/' . $paiement['order_ref']) ?>"><?= e($paiement['order_ref']) ?></a></td>
            <td><?= e(substr((string) $paiement['created_at'], 0, 16)) ?></td>
            <td><?= e($paiement['customer_email']) ?></td>
            <td><?= e($paiement['card_brand']) ?> ****<?= e($paiement['card_last4']) ?></td>
            <td><?= e(money((int) $paiement['amount_cents'])) ?></td>
            <td>
                <?php if ($paiement['status'] === 'accepte'): ?>
                    <span class="badge badge-payee" data-testid="statut-paiement">accepté</span>
                <?php else: ?>
                    <span class="badge badge-annulee" data-testid="statut-paiement">refusé</span>
                    <?php if ($paiement['failure_reason'] !== null): ?>
                        <small><?= e($paiement['failure_reason']) ?></small>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($paiement['status'] === 'accepte' && !($paiement['reconciled'] ?? false)): ?>
                    <form method="post" action="<?= u('/comptabilite/paiements/' . $paiement['id'] . '/rapprocher') ?>" class="formulaire-mini" data-testid="form-rapprocher">
                        <?= $csrfField ?>
                        <button type="submit" class="bouton bouton-secondaire">Rapprocher</button>
                    </form>
                <?php elseif ($paiement['reconciled'] ?? false): ?>
                    <span data-testid="paiement-rapproche">Rapproché</span>
                <?php else: ?>
                    <span class="vide">—</span>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
