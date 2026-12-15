<?php

declare(strict_types=1);

namespace TestMe\Tests\AdequationFonctionnelle;

use TestMe\Tests\Support\ApplicationTestCase;
use TestMe\Tests\Support\Fixture;

/**
 * ISO 25010 — Adéquation fonctionnelle : authentification et inscription.
 */
final class AuthentificationTest extends ApplicationTestCase
{
    public function testConnexionClientReussieRedirigeVersLAccueil(): void
    {
        $response = $this->login(Fixture::CLIENT_EMAIL, Fixture::CLIENT_PASSWORD);

        $this->assertRedirectsTo('/', $response);
        self::assertSame('usr_client', $this->session->get('user_id'));
    }

    public function testChaqueRoleAtterritDansSonEspace(): void
    {
        $this->assertRedirectsTo('/admin', $this->login(Fixture::ADMIN_EMAIL, Fixture::ADMIN_PASSWORD));
        $this->assertRedirectsTo('/comptabilite', $this->login(Fixture::COMPTABLE_EMAIL, Fixture::COMPTABLE_PASSWORD));
        $this->assertRedirectsTo('/expedition', $this->login(Fixture::EXPEDITEUR_EMAIL, Fixture::EXPEDITEUR_PASSWORD));
    }

    public function testConnexionRefuseeAvecUnMauvaisMotDePasse(): void
    {
        $response = $this->login(Fixture::CLIENT_EMAIL, 'MauvaisMotDePasse');

        self::assertSame(401, $response->status);
        self::assertStringContainsString('data-testid="message-erreur"', $response->body);
        self::assertNull($this->session->get('user_id'));
    }

    public function testConnexionRefuseeAvecUneAdresseInconnue(): void
    {
        $response = $this->login('inconnu@testme.fr', 'MotDePasse123');

        self::assertSame(401, $response->status);
        self::assertNull($this->session->get('user_id'));
    }

    public function testInscriptionCreeUnCompteClientEtOuvreLaSession(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Nouvelle Étudiante',
            'email' => 'etudiante@testme.fr',
            'password' => 'MotDePasse123',
            'password_confirmation' => 'MotDePasse123',
        ]);

        $this->assertRedirectsTo('/produits', $response);

        $utilisateur = $this->app->users->findByEmail('etudiante@testme.fr');
        self::assertNotNull($utilisateur);
        self::assertSame('client', $utilisateur['role']);
        self::assertSame($utilisateur['id'], $this->session->get('user_id'));
    }

    public function testInscriptionRefuseeSiLeMotDePasseEstTropCourt(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Étudiant Pressé',
            'email' => 'presse@testme.fr',
            'password' => 'court',
            'password_confirmation' => 'court',
        ]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('au moins 8 caractères', $response->body);
        self::assertNull($this->app->users->findByEmail('presse@testme.fr'));
    }

    public function testInscriptionRefuseeSiLesMotsDePasseDifferent(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Étudiante Distraite',
            'email' => 'distraite@testme.fr',
            'password' => 'MotDePasse123',
            'password_confirmation' => 'MotDePasse124',
        ]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('ne correspondent pas', $response->body);
    }

    public function testInscriptionRefuseeSiLEmailExisteDeja(): void
    {
        $response = $this->post('/inscription', [
            'name' => 'Doublon',
            'email' => Fixture::CLIENT_EMAIL,
            'password' => 'MotDePasse123',
            'password_confirmation' => 'MotDePasse123',
        ]);

        self::assertSame(422, $response->status);
        self::assertStringContainsString('existe déjà', $response->body);
    }

    public function testDeconnexionFermeLaSession(): void
    {
        $this->loginAsClient();
        self::assertNotNull($this->session->get('user_id'));

        $response = $this->post('/deconnexion');

        $this->assertRedirectsTo('/', $response);
        self::assertNull($this->session->get('user_id'));
    }

    public function testPageProtegeeRedirigeUnVisiteurVersLaConnexion(): void
    {
        $response = $this->get('/panier');

        $this->assertRedirectsTo('/connexion?suite=%2Fpanier', $response);
    }

    public function testLaConnexionRestaureLaDestinationDemandee(): void
    {
        $response = $this->post('/connexion', [
            'email' => Fixture::CLIENT_EMAIL,
            'password' => Fixture::CLIENT_PASSWORD,
            'suite' => '/mes-commandes',
        ]);

        $this->assertRedirectsTo('/mes-commandes', $response);
    }
}
