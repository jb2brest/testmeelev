<?php

declare(strict_types=1);

namespace TestMe\Tests\AdequationFonctionnelle;

use TestMe\Tests\Support\ApplicationTestCase;
use TestMe\Tests\Support\Fixture;

/**
 * ISO 25010 — Adéquation fonctionnelle : gestion du panier et calcul des totaux.
 */
final class PanierTest extends ApplicationTestCase
{
    public function testPanierVideAuDepart(): void
    {
        $this->loginAsClient();

        $response = $this->get('/panier');

        $this->assertHtmlContains('data-testid="panier-vide"', $response);
    }

    public function testAjoutDUnProduitAuPanier(): void
    {
        $this->loginAsClient();

        $response = $this->post('/panier/ajouter', ['product_id' => 'prd_cable', 'quantite' => 1]);
        $this->assertRedirectsTo('/panier', $response);

        $panier = $this->get('/panier');
        $this->assertHtmlContains('Câble USB-C', $panier);
        self::assertSame(1, substr_count($panier->body, 'data-testid="ligne-panier"'));
    }

    public function testTotauxDUneLigne(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $response = $this->get('/panier');

        self::assertStringContainsString('9,99 €', $response->body);   // total HT
        self::assertStringContainsString('2,00 €', $response->body);   // TVA 20 %
        self::assertStringContainsString('11,99 €', $response->body);  // total TTC
    }

    public function testTotauxSurPlusieursLignes(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');    // 9,99
        $this->addToCart('prd_souris');   // 19,99

        $response = $this->get('/panier');

        self::assertStringContainsString('29,98 €', $response->body); // HT
        self::assertStringContainsString('35,98 €', $response->body); // TTC
        self::assertSame(2, substr_count($response->body, 'data-testid="ligne-panier"'));
    }

    public function testAjouterDeuxFoisLeMemeProduitAugmenteLaQuantite(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $this->addToCart('prd_cable');

        $response = $this->get('/panier');

        self::assertSame(1, substr_count($response->body, 'data-testid="ligne-panier"'));
        self::assertStringContainsString('19,98 €', $response->body);
    }

    public function testModificationDeLaQuantite(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $this->post('/panier/modifier', ['product_id' => 'prd_cable', 'quantite' => 3]);

        self::assertStringContainsString('29,97 €', $this->get('/panier')->body);
    }

    public function testQuantiteAZeroRetireLaLigne(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $this->post('/panier/modifier', ['product_id' => 'prd_cable', 'quantite' => 0]);

        self::assertStringContainsString('data-testid="panier-vide"', $this->get('/panier')->body);
    }

    public function testSuppressionDUnArticle(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');
        $this->addToCart('prd_souris');

        $this->post('/panier/supprimer', ['product_id' => 'prd_cable']);

        $panier = $this->get('/panier')->body;
        self::assertStringNotContainsString('Câble USB-C', $panier);
        self::assertStringContainsString('Souris ergonomique', $panier);
    }

    public function testViderLePanier(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $this->post('/panier/vider');

        self::assertStringContainsString('data-testid="panier-vide"', $this->get('/panier')->body);
    }

    public function testAjoutDUnProduitInexistantRefuse(): void
    {
        $this->loginAsClient();

        $response = $this->post('/panier/ajouter', ['product_id' => 'prd_fantome', 'quantite' => 1]);

        $this->assertRedirectsTo('/produits', $response);
        self::assertStringContainsString('data-testid="panier-vide"', $this->get('/panier')->body);
    }

    public function testAlerteQuandLaQuantiteDepasseLeStock(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_ecran', 5); // stock = 2

        $response = $this->get('/panier');

        self::assertStringContainsString('data-testid="alertes-stock"', $response->body);
    }

    public function testLePanierEstPropreAChaqueSession(): void
    {
        $this->loginAsClient();
        $this->addToCart('prd_cable');

        $this->post('/deconnexion');
        $this->login(Fixture::CLIENT_EMAIL, Fixture::CLIENT_PASSWORD);

        self::assertSame(1, substr_count($this->get('/panier')->body, 'data-testid="ligne-panier"'));
    }
}
