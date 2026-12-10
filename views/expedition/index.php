<?php
/** Espace expéditeur : préparation, expédition, livraison. */
$sections = [
    ['titre' => 'À préparer', 'commandes' => $aPreparer, 'action' => 'expedier', 'libelle' => 'Marquer expédiée'],
    ['titre' => 'En cours d’expédition', 'commandes' => $enCours, 'action' => 'expedier', 'libelle' => 'Marquer expédiée'],
    ['titre' => 'Expédiées', 'commandes' => $expediees, 'action' => 'livrer', 'libelle' => 'Marquer livrée'],
];
?>
<h1>Expéditions</h1>

<?php foreach ($sections as $section): ?>
    <section class="bloc">
        <h2><?= e($section['titre']) ?> (<?= count($section['commandes']) ?>)</h2>

        <?php if ($section['commandes'] === []): ?>
            <p class="vide">Aucune commande dans cette étape.</p>
        <?php else: ?>
            <table class="tableau" data-testid="table-expedition">
                <thead>
                <tr>
                    <th scope="col">Commande</th>
                    <th scope="col">Client</th>
                    <th scope="col">Adresse</th>
                    <th scope="col">Articles</th>
                    <th scope="col">Suivi</th>
                    <th scope="col">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($section['commandes'] as $commande): ?>
                    <tr data-testid="ligne-expedition" data-ref="<?= e($commande['ref']) ?>">
                        <td><?= e($commande['ref']) ?></td>
                        <td><?= e($commande['shipping']['name']) ?></td>
                        <td><?= e($commande['shipping']['address']) ?>, <?= e($commande['shipping']['zip']) ?> <?= e($commande['shipping']['city']) ?></td>
                        <td><?= count($commande['items']) ?></td>
                        <td>
                            <?php if ($commande['tracking_number'] !== null): ?>
                                <code><?= e($commande['tracking_number']) ?></code>
                            <?php else: ?>
                                <span class="vide">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= u('/expedition/' . $commande['ref'] . '/' . $section['action']) ?>" class="formulaire-mini" data-testid="form-expedition">
                                <?= $csrfField ?>
                                <?php if ($section['action'] === 'expedier'): ?>
                                    <input type="text" name="tracking" placeholder="N° de suivi (auto)" aria-label="Numéro de suivi">
                                <?php endif; ?>
                                <button type="submit" class="bouton"><?= e($section['libelle']) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<section class="bloc">
    <h2>Dernières livraisons</h2>
    <ul class="liste-commandes">
        <?php foreach ($livrees as $commande): ?>
            <li><?= e($commande['ref']) ?> — <?= e($commande['shipping']['city']) ?> — suivi <?= e((string) $commande['tracking_number']) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
