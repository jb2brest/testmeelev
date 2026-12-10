<?php
/** Tableau de bord administrateur. */
?>
<h1>Administration</h1>

<ul class="grille-kpi" data-testid="kpi-admin">
    <li><span class="kpi-valeur" data-testid="kpi-produits"><?= (int) $nbProduits ?></span><span class="kpi-libelle">produits (<?= (int) $nbProduitsActifs ?> actifs)</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-clients"><?= (int) $nbClients ?></span><span class="kpi-libelle">clients</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-commandes"><?= (int) $nbCommandes ?></span><span class="kpi-libelle">commandes</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-ca"><?= e(money((int) $chiffreAffaires)) ?></span><span class="kpi-libelle">encaissé</span></li>
    <li><span class="kpi-valeur" data-testid="kpi-taux-refus"><?= e(number_format($tauxRefus * 100, 1, ',', ' ')) ?> %</span><span class="kpi-libelle">taux de refus</span></li>
</ul>

<nav class="raccourcis">
    <a class="bouton" href="<?= u('/admin/produits') ?>" data-testid="lien-admin-produits">Gérer les produits</a>
    <a class="bouton bouton-secondaire" href="<?= u('/admin/utilisateurs') ?>" data-testid="lien-admin-utilisateurs">Comptes</a>
    <a class="bouton bouton-secondaire" href="<?= u('/admin/commandes') ?>" data-testid="lien-admin-commandes">Commandes</a>
</nav>

<h2>Dernières commandes</h2>
<table class="tableau" data-testid="table-dernieres-commandes">
    <thead>
    <tr>
        <th scope="col">Référence</th>
        <th scope="col">Client</th>
        <th scope="col">Date</th>
        <th scope="col">Total TTC</th>
        <th scope="col">Statut</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($dernieresCommandes as $commande): ?>
        <tr>
            <td><a href="<?= u('/commande/' . $commande['ref']) ?>"><?= e($commande['ref']) ?></a></td>
            <td><?= e($commande['customer_email']) ?></td>
            <td><?= e(substr((string) $commande['created_at'], 0, 10)) ?></td>
            <td><?= e(money((int) $commande['total_ttc_cents'])) ?></td>
            <td><span class="<?= e(status_class((string) $commande['status'])) ?>"><?= e(status_label((string) $commande['status'])) ?></span></td>
        </tr>
    <?php endforeach; ?>
    <?php if ($dernieresCommandes === []): ?>
        <tr><td colspan="5">Aucune commande enregistrée.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
