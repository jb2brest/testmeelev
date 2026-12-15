<?php

declare(strict_types=1);

namespace TestMe\Tests\AdequationFonctionnelle;

use TestMe\Tests\Support\ApplicationTestCase;

/**
 * ISO 25010 — Adéquation fonctionnelle : chaque rôle dispose de son périmètre.
 */
final class RolesTest extends ApplicationTestCase
{
    public function testAdministrateurAccedeAuTableauDeBord(): void
    {
        $this->loginAsAdmin();

        $this->assertHtmlContains('Administration', $this->get('/admin'));
    }

    public function testClientRefuseSurLaZoneAdministration(): void
    {
        $this->loginAsClient();

        self::assertSame(403, $this->get('/admin')->status);
        self::assertSame(403, $this->get('/admin/produits')->status);
    }

    public function testComptableRefuseSurLaZoneAdministration(): void
    {
        $this->loginAsComptable();

        self::assertSame(403, $this->get('/admin')->status);
    }

    public function testComptableAccedeALaComptabilite(): void
    {
        $this->loginAsComptable();

        $this->assertHtmlContains('Comptabilité', $this->get('/comptabilite'));
    }

    public function testAdministrateurRefuseSurLaComptabilite(): void
    {
        $this->loginAsAdmin();

        self::assertSame(403, $this->get('/comptabilite')->status);
    }

    public function testExpediteurAccedeAuxExpeditions(): void
    {
        $this->loginAsExpediteur();

        $this->assertHtmlContains('Expéditions', $this->get('/expedition'));
    }

    public function testAdministrateurCreeUnProduit(): void
    {
        $this->loginAsAdmin();

        $response = $this->post('/admin/produits', [
            'sku' => 'tm-200',
            'name' => 'Station d’accueil USB-C',
            'description' => 'Station 8 en 1 avec HDMI et Ethernet.',
            'prix' => '79,90',
            'stock' => '4',
            'category' => 'Accessoires',
            'active' => '1',
        ]);

        $this->assertRedirectsTo('/admin/produits', $response);

        $produit = $this->app->products->search('Station d’accueil')[0] ?? null;
        self::assertNotNull($produit);
        self::assertSame(7990, $produit['price_cents']);
        self::assertSame('TM-200', $produit['sku']);
        self::assertStringContainsString('Station d’accueil USB-C', $this->get('/produits')->body);
    }

    public function testAdministrateurModifieUnProduit(): void
    {
        $this->loginAsAdmin();

        $this->post('/admin/produits/prd_cable', [
            'sku' => 'TM-100',
            'name' => 'Câble USB-C renforcé',
            'description' => 'Gaine tressée.',
            'prix' => '12,50',
            'stock' => '25',
            'category' => 'Accessoires',
            'active' => '1',
        ]);

        $produit = $this->productById('prd_cable');
        self::assertSame('Câble USB-C renforcé', $produit['name']);
        self::assertSame(1250, $produit['price_cents']);
        self::assertSame(25, $produit['stock']);
    }

    public function testAdministrateurSupprimeUnProduit(): void
    {
        $this->loginAsAdmin();

        $response = $this->post('/admin/produits/prd_cable/supprimer');

        $this->assertRedirectsTo('/admin/produits', $response);
        self::assertNull($this->productById('prd_cable'));
    }

    public function testUnPrixNulEstRefuseALaCreation(): void
    {
        $this->loginAsAdmin();

        $response = $this->post('/admin/produits', [
            'sku' => 'TM-300',
            'name' => 'Produit gratuit',
            'description' => '',
            'prix' => '0',
            'stock' => '1',
            'category' => 'Divers',
            'active' => '1',
        ]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('prix doit être un montant positif', $response->body);
        self::assertNull($this->app->products->find('TM-300'));
    }

    public function testUneReferenceDejaUtiliseeEstRefusee(): void
    {
        $this->loginAsAdmin();

        $response = $this->post('/admin/produits', [
            'sku' => 'TM-100',
            'name' => 'Doublon de référence',
            'description' => '',
            'prix' => '5,00',
            'stock' => '1',
            'category' => 'Divers',
            'active' => '1',
        ]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('déjà utilisée', $response->body);
    }

    public function testComptableVoitLesPaiementsEtRapprocheUnEncaissement(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $this->checkout();
        $paiementId = $this->database()['payments'][0]['id'];
        $reference = $this->database()['payments'][0]['order_ref'];

        $this->post('/deconnexion');
        $this->loginAsComptable();

        $page = $this->get('/comptabilite');
        $this->assertHtmlContains($reference, $page);
        self::assertStringContainsString('accepté', $page->body);

        $response = $this->post('/comptabilite/paiements/' . $paiementId . '/rapprocher');

        $this->assertRedirectsTo('/comptabilite', $response);
        self::assertTrue($this->database()['payments'][0]['reconciled']);
        self::assertStringContainsString('Rapproché', $this->get('/comptabilite')->body);
    }

    public function testComptableExporteLesPaiementsEnCsv(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $this->checkout();
        $reference = $this->database()['payments'][0]['order_ref'];

        $this->post('/deconnexion');
        $this->loginAsComptable();

        $response = $this->get('/comptabilite/export.csv');

        self::assertSame(200, $response->status);
        self::assertStringContainsString('text/csv', (string) $response->header('Content-Type'));
        self::assertStringContainsString('reference;date;client', $response->body);
        self::assertStringContainsString($reference, $response->body);
    }

    public function testExpediteurExpediePuisLivreUneCommandePayee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $reference = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));

        $this->post('/deconnexion');
        $this->loginAsExpediteur();

        $response = $this->post('/expedition/' . $reference . '/expedier', ['tracking' => 'COLIS-123']);
        $this->assertRedirectsTo('/expedition', $response);

        $commande = $this->lastOrder();
        self::assertSame('expediee', $commande['status']);
        self::assertSame('COLIS-123', $commande['tracking_number']);

        $this->post('/expedition/' . $reference . '/livrer');
        self::assertSame('livree', $this->lastOrder()['status']);
    }

    public function testExpediteurNePeutPasExpedierUneCommandeNonPayee(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $reference = str_replace('/commande/', '', (string) $this->checkout('4000000000000002')->header('Location') ?? '');
        $this->post('/deconnexion');

        $this->loginAsExpediteur();
        $this->post('/expedition/' . $reference . '/expedier');

        self::assertSame('annulee', $this->lastOrder()['status']);
    }

    public function testAdministrateurChangeLeStatutDUneCommande(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $reference = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));

        $this->post('/deconnexion');
        $this->loginAsAdmin();

        $this->post('/admin/commandes/' . $reference . '/statut', ['statut' => 'en_preparation']);

        self::assertSame('en_preparation', $this->lastOrder()['status']);
    }

    public function testAnnulationParLAdministrateurRestaureLeStock(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable', 2);
        $reference = str_replace('/commande/', '', (string) $this->checkout()->header('Location'));
        self::assertSame(8, $this->productById('prd_cable')['stock']);

        $this->post('/deconnexion');
        $this->loginAsAdmin();
        $this->post('/admin/commandes/' . $reference . '/statut', ['statut' => 'annulee']);

        self::assertSame('annulee', $this->lastOrder()['status']);
        self::assertSame(10, $this->productById('prd_cable')['stock']);
    }
}
