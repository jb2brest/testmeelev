<?php

declare(strict_types=1);

namespace TestMe\Tests\AdequationFonctionnelle;

use TestMe\Tests\Support\ApplicationTestCase;

/**
 * ISO 25010 — Adéquation fonctionnelle (complétude, correction, pertinence).
 *
 * Exigences couvertes : consultation du catalogue sans authentification,
 * recherche, filtre par catégorie, tri, fiche produit.
 */
final class CatalogueTest extends ApplicationTestCase
{
    public function testCatalogueConsultableSansAuthentification(): void
    {
        $response = $this->get('/produits');

        $this->assertHtmlContains('Catalogue', $response);
        $this->assertStringNotContainsString('Connectez-vous pour accéder', $response->body);
    }

    public function testCatalogueAfficheUniquementLesProduitsActifs(): void
    {
        $response = $this->get('/produits');

        $this->assertSame(6, substr_count($response->body, 'data-testid="carte-produit"'));
        $this->assertStringNotContainsString('Mini clavier', $response->body);
    }

    public function testFicheProduitAfficheNomPrixEtStock(): void
    {
        $response = $this->get('/produit/prd_souris');

        $this->assertHtmlContains('Souris ergonomique', $response);
        $this->assertStringContainsString('19,99 €', $response->body);
        $this->assertStringContainsString('5 unité(s) disponible(s)', $response->body);
    }

    public function testProduitInexistantRenvoieUnePage404(): void
    {
        $response = $this->get('/produit/prd_inconnu');

        self::assertSame(404, $response->status);
        self::assertStringContainsString('introuvable', mb_strtolower($response->body));
    }

    public function testProduitInactifNonAccessiblePubliquement(): void
    {
        $response = $this->get('/produit/prd_retire');

        self::assertSame(404, $response->status);
    }

    public function testRechercheParMotCleFiltreLeCatalogue(): void
    {
        $response = $this->get('/produits', ['q' => 'câble']);

        self::assertStringContainsString('Câble USB-C', $response->body);
        self::assertStringNotContainsString('Écran 27 pouces', $response->body);
        self::assertSame(1, substr_count($response->body, 'data-testid="carte-produit"'));
    }

    public function testRechercheSansResultatAfficheUnMessageExplicite(): void
    {
        $response = $this->get('/produits', ['q' => 'produit-qui-nexiste-pas']);

        self::assertSame(200, $response->status);
        self::assertStringContainsString('Aucun produit ne correspond', $response->body);
    }

    public function testFiltreParCategorie(): void
    {
        $response = $this->get('/produits', ['categorie' => 'Audio']);

        self::assertSame(1, substr_count($response->body, 'data-testid="carte-produit"'));
        self::assertStringContainsString('Casque audio', $response->body);
    }

    public function testTriParPrixCroissant(): void
    {
        $response = $this->get('/produits', ['tri' => 'prix_croissant']);

        $positionCable = strpos($response->body, 'Câble USB-C');
        $positionEcran = strpos($response->body, 'Écran 27 pouces');

        self::assertNotFalse($positionCable);
        self::assertNotFalse($positionEcran);
        self::assertLessThan($positionEcran, $positionCable, 'Le produit le moins cher doit apparaître en premier.');
    }

    public function testTriParPrixDecroissant(): void
    {
        $response = $this->get('/produits', ['tri' => 'prix_decroissant']);

        self::assertLessThan(
            strpos($response->body, 'Câble USB-C'),
            strpos($response->body, 'Écran 27 pouces'),
        );
    }

    public function testPageAccueilPubliqueAfficheLesProduitsMisEnAvant(): void
    {
        $response = $this->get('/');

        $this->assertHtmlContains('Bienvenue sur Test', $response);
        self::assertSame(6, substr_count($response->body, 'data-testid="carte-produit"'));
    }
}
