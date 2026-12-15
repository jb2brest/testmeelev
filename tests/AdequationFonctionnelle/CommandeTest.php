<?php

declare(strict_types=1);

namespace TestMe\Tests\AdequationFonctionnelle;

use TestMe\Tests\Support\ApplicationTestCase;

/**
 * ISO 25010 — Adéquation fonctionnelle : passage de commande et paiement simulé.
 *
 * Deux cartes de test : 4242 4242 4242 4242 (acceptée) et
 * 4000 0000 0000 0002 (refusée).
 */
final class CommandeTest extends ApplicationTestCase
{
    public function testPaiementAccepteCreeUneCommandePayee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable', 2);

        $response = $this->checkout();

        self::assertContains($response->status, [301, 302]);
        self::assertStringStartsWith('/commande/CMD-', (string) $response->header('Location'));

        $commande = $this->lastOrder();
        self::assertSame('payee', $commande['status']);
        self::assertSame(1998, $commande['total_ht_cents']);
        self::assertSame(400, $commande['tva_cents']);
        self::assertSame(2398, $commande['total_ttc_cents']);
        self::assertNotNull($commande['paid_at']);
    }

    public function testPaiementAccepteEnregistreUnPaiementEtDecrementeLeStock(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable', 3);

        $this->checkout();

        $paiement = $this->database()['payments'][0];
        self::assertSame('accepte', $paiement['status']);
        self::assertSame('4242', $paiement['card_last4']);
        self::assertSame('Visa', $paiement['card_brand']);

        self::assertSame(7, $this->productById('prd_cable')['stock']);
    }

    public function testLePanierEstVideApresUneCommandeReussie(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $this->checkout();

        self::assertStringContainsString('data-testid="panier-vide"', $this->get('/panier')->body);
    }

    public function testPaiementRefuseAnnuleLaCommande(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('4000000000000002');

        self::assertSame(422, $response->status);
        self::assertStringContainsString('provision insuffisante', $response->body);

        $commande = $this->lastOrder();
        self::assertSame('annulee', $commande['status']);
        self::assertNull($commande['paid_at']);

        $paiement = $this->database()['payments'][0];
        self::assertSame('refuse', $paiement['status']);
    }

    public function testCarteExpireeRefusee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('4242424242424242', '01/20');

        self::assertSame(422, $response->status);
        self::assertStringContainsString('expirée', $response->body);
        self::assertSame('refuse', $this->database()['payments'][0]['status']);
    }

    public function testNumeroDeCarteInvalideRefuse(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('1234567890123456');

        self::assertSame(422, $response->status);
        self::assertStringContainsString('numéro de carte est invalide', $response->body);
    }

    public function testCryptogrammeInvalideRefuse(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('4242424242424242', '12/30', ['card_cvv' => '1']);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('cryptogramme', $response->body);
    }

    public function testCarteInconnueRefusee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        // Numéro valide au sens de Luhn mais absent du jeu de cartes de test.
        $response = $this->checkout('4111111111111111');

        self::assertSame(422, $response->status);
        self::assertStringContainsString('Carte inconnue', $response->body);
    }

    public function testStockInsuffisantRefuseLaCommande(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_ecran', 3); // stock = 2

        $response = $this->checkout();

        self::assertSame(422, $response->status);
        self::assertStringContainsString('Stock insuffisant', $response->body);
        self::assertSame([], $this->database()['orders']);
        self::assertSame(2, $this->productById('prd_ecran')['stock']);
    }

    public function testAdresseDeLivraisonIncompleteRefusee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('4242424242424242', '12/30', ['zip' => '']);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('code postal', $response->body);
        self::assertSame([], $this->database()['orders']);
    }

    public function testCodePostalMalFormeRefuse(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->checkout('4242424242424242', '12/30', ['zip' => '750']);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('5 chiffres', $response->body);
    }

    public function testChaqueCommandeRecoitUneReferenceUnique(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $this->checkout();
        $this->addToCart('prd_souris');
        $this->checkout();

        $references = array_column($this->database()['orders'], 'ref');
        self::assertCount(2, $references);
        self::assertCount(2, array_unique($references));
    }

    public function testConfirmationAfficheLesTotauxEtLeStatut(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable', 2);
        $ref = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));

        $response = $this->get('/commande/' . $ref);

        $this->assertHtmlContains($ref, $response);
        self::assertStringContainsString('Payée', $response->body);
        self::assertStringContainsString('23,98 €', $response->body);
    }

    public function testMesCommandesNeMontreQueCellesDuClientConnecte(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $ref = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));

        $response = $this->get('/mes-commandes');

        $this->assertHtmlContains($ref, $response);
        self::assertSame(1, substr_count($response->body, 'data-testid="ligne-commande"'));
    }

    public function testUnClientNePeutPasConsulterLaCommandeDUneAutreClient(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $ref = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));

        $this->post('/deconnexion');
        $this->login('client2@testme.fr', 'Client123!');

        self::assertSame(403, $this->get('/commande/' . $ref)->status);
    }

    public function testCommandeVideRedirigeVersLePanier(): void
    {
        $this->loginAsClient();

        $this->assertRedirectsTo('/panier', $this->get('/commande'));
    }
}
