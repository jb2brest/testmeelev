<?php
/** Formulaire de paiement (adresse de livraison + carte bancaire). */
?>
<h1>Paiement</h1>

<?php if (is_array($erreurs) && $erreurs !== []): ?>
    <ul class="message message-erreur" data-testid="liste-erreurs">
        <?php foreach ($erreurs as $erreur): ?>
            <li data-testid="message-erreur"><?= e($erreur) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="deux-colonnes">
    <form method="post" action="<?= u('/commande') ?>" class="formulaire formulaire-large" data-testid="form-paiement">
        <?= $csrfField ?>

        <fieldset>
            <legend>Adresse de livraison</legend>
            <label>
                <span>Nom du destinataire</span>
                <input type="text" name="name" value="<?= e($livraison['name'] ?? '') ?>" required data-testid="champ-livraison-nom">
            </label>
            <label>
                <span>Adresse</span>
                <input type="text" name="address" value="<?= e($livraison['address'] ?? '') ?>" required data-testid="champ-livraison-adresse">
            </label>
            <label>
                <span>Code postal</span>
                <input type="text" name="zip" value="<?= e($livraison['zip'] ?? '') ?>" pattern="\d{5}" required data-testid="champ-livraison-cp">
            </label>
            <label>
                <span>Ville</span>
                <input type="text" name="city" value="<?= e($livraison['city'] ?? '') ?>" required data-testid="champ-livraison-ville">
            </label>
            <label>
                <span>Pays</span>
                <input type="text" name="country" value="<?= e($livraison['country'] ?? 'France') ?>" data-testid="champ-livraison-pays">
            </label>
        </fieldset>

        <fieldset>
            <legend>Carte bancaire</legend>
            <p class="aide">
                Cartes de test : <code><?= e($carteAcceptee) ?></code> (acceptée) et
                <code><?= e($carteRefusee) ?></code> (refusée). Date d’expiration au format MM/AA.
            </p>
            <label>
                <span>Numéro de carte</span>
                <input type="text" name="card_number" value="<?= e($carte['number'] ?? '') ?>" inputmode="numeric"
                       autocomplete="cc-number" placeholder="4242 4242 4242 4242" required data-testid="champ-carte-numero">
            </label>
            <label>
                <span>Titulaire</span>
                <input type="text" name="card_holder" value="<?= e($carte['holder'] ?? '') ?>" required data-testid="champ-carte-titulaire">
            </label>
            <label>
                <span>Expiration (MM/AA)</span>
                <input type="text" name="card_expiry" value="<?= e($carte['expiry'] ?? '') ?>" placeholder="12/30" pattern="(0[1-9]|1[0-2])/\d{2}" required data-testid="champ-carte-expiration">
            </label>
            <label>
                <span>Cryptogramme (CVV)</span>
                <input type="text" name="card_cvv" value="<?= e($carte['cvv'] ?? '') ?>" inputmode="numeric" maxlength="4" placeholder="123" required data-testid="champ-carte-cvv">
            </label>
        </fieldset>

        <button type="submit" class="bouton" data-testid="bouton-payer">Payer <?= e(money($totaux['ttc'])) ?></button>
    </form>

    <aside class="recapitulatif">
        <h2>Récapitulatif</h2>
        <ul class="liste-recap">
            <?php foreach ($lignes as $ligne): ?>
                <li>
                    <span><?= e($ligne['product']['name']) ?> × <?= (int) $ligne['qty'] ?></span>
                    <span><?= e(money($ligne['line_ht_cents'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl class="totaux">
            <dt>Total HT</dt><dd><?= e(money($totaux['ht'])) ?></dd>
            <dt>TVA</dt><dd><?= e(money($totaux['tva'])) ?></dd>
            <dt>Total TTC</dt><dd data-testid="total-ttc"><?= e(money($totaux['ttc'])) ?></dd>
        </dl>
        <p><a href="<?= u('/panier') ?>">Modifier le panier</a></p>
    </aside>
</div>
