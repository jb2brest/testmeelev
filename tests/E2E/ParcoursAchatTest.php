<?php

declare(strict_types=1);

namespace TestMe\Tests\E2E;

use Facebook\WebDriver\WebDriverBy;

/**
 * E2E — parcours critique : connexion client puis achat complet dans un vrai
 * navigateur (session PHP réelle, CSRF réel, redirections réelles).
 */
final class ParcoursAchatTest extends SeleniumTestCase
{
    private const CLIENT_EMAIL = 'client@testme.fr';
    private const CLIENT_PASSWORD = 'Client123!';

    public function testLeClientSeConnecte(): void
    {
        $this->seConnecter(self::CLIENT_EMAIL, self::CLIENT_PASSWORD);

        $this->waitFor('nav-panier');
        self::assertSame(self::$baseUrl . '/', $this->driver->getCurrentURL());
    }

}
