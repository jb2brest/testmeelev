<?php
/** Liste des comptes. */
?>
<h1>Comptes</h1>

<p class="raccourcis"><a class="bouton bouton-secondaire" href="<?= u('/admin') ?>">Retour au tableau de bord</a></p>

<table class="tableau" data-testid="table-utilisateurs">
    <thead>
    <tr>
        <th scope="col">Nom</th>
        <th scope="col">E-mail</th>
        <th scope="col">Rôle</th>
        <th scope="col">Créé le</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($utilisateurs as $utilisateur): ?>
        <tr data-testid="ligne-utilisateur">
            <td><?= e($utilisateur['name']) ?></td>
            <td><?= e($utilisateur['email']) ?></td>
            <td><span class="badge badge-<?= e($utilisateur['role']) ?>"><?= e($utilisateur['role']) ?></span></td>
            <td><?= e(substr((string) $utilisateur['created_at'], 0, 10)) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
