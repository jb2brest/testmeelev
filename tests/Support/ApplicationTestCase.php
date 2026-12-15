<?php

declare(strict_types=1);

namespace TestMe\Tests\Support;

use PHPUnit\Framework\TestCase;
use TestMe\Application;
use TestMe\Http\ArraySessionStore;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Security\Csrf;
use TestMe\Storage\JsonDatabase;

/**
 * Base commune : chaque test dispose d'une base JSON neuve, d'une session en
 * mémoire et d'une horloge figée.
 */
abstract class ApplicationTestCase extends TestCase
{
    protected Application $app;
    protected ArraySessionStore $session;
    protected string $dataPath;

    protected function setUp(): void
    {
        $this->dataPath = sys_get_temp_dir() . '/testme-' . bin2hex(random_bytes(6)) . '/db.json';
        Fixture::write($this->dataPath);

        $this->session = new ArraySessionStore();
        $this->app = new Application($this->dataPath, $this->session, FixedClock::default());
        JsonDatabase::resetReadCounter();
    }

    protected function tearDown(): void
    {
        foreach ([$this->dataPath, $this->dataPath . '.lock'] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        $directory = dirname($this->dataPath);
        if (is_dir($directory)) {
            @rmdir($directory);
        }
    }

    /** @param array<string, mixed> $query */
    protected function get(string $path, array $query = []): Response
    {
        return $this->app->kernel->handle(new Request('GET', $path, $query));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $query
     */
    protected function post(string $path, array $data = [], bool $withToken = true, array $query = []): Response
    {
        if ($withToken) {
            $data['_token'] = $this->token();
        }

        return $this->app->kernel->handle(new Request('POST', $path, $query, $data));
    }

    protected function token(): string
    {
        return (new Csrf($this->session))->token();
    }

    protected function login(string $email, string $password): Response
    {
        return $this->post('/connexion', ['email' => $email, 'password' => $password]);
    }

    protected function loginAsClient(): void
    {
        $this->login(Fixture::CLIENT_EMAIL, Fixture::CLIENT_PASSWORD);
    }

    protected function loginAsAdmin(): void
    {
        $this->login(Fixture::ADMIN_EMAIL, Fixture::ADMIN_PASSWORD);
    }

    protected function loginAsComptable(): void
    {
        $this->login(Fixture::COMPTABLE_EMAIL, Fixture::COMPTABLE_PASSWORD);
    }

    protected function loginAsExpediteur(): void
    {
        $this->login(Fixture::EXPEDITEUR_EMAIL, Fixture::EXPEDITEUR_PASSWORD);
    }

    /** @return array<string, mixed> */
    protected function database(): array
    {
        $data = json_decode((string) file_get_contents($this->dataPath), true);

        return is_array($data) ? $data : [];
    }

    /** @param array<string, mixed> $data */
    protected function writeDatabase(array $data): void
    {
        file_put_contents(
            $this->dataPath,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
        );
    }

    /** @return array<string, mixed>|null */
    protected function productById(string $id): ?array
    {
        foreach ($this->database()['products'] ?? [] as $product) {
            if (($product['id'] ?? null) === $id) {
                return $product;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    protected function lastOrder(): array
    {
        $orders = $this->database()['orders'] ?? [];
        $order = end($orders);

        return is_array($order) ? $order : [];
    }

    /**
     * Suit une redirection comme le ferait un navigateur : la page cible est
     * chargée et les messages éphémères sont consommés.
     */
    protected function follow(Response $response): Response
    {
        $location = $response->header('Location');

        return $location === null ? $response : $this->get($location);
    }

    /** Ajoute un article au panier puis affiche le panier (parcours navigateur). */
    protected function addToCart(string $productId, int $quantity = 1): Response
    {
        return $this->follow($this->post('/panier/ajouter', [
            'product_id' => $productId,
            'quantite' => $quantity,
        ]));
    }

    /** @param array<string, string> $overrides */
    protected function checkout(string $cardNumber = '4242424242424242', string $expiry = '12/30', array $overrides = []): Response
    {
        return $this->post('/commande', $overrides + [
            'name' => 'Camille Client',
            'address' => '12 rue des Lilas',
            'zip' => '69003',
            'city' => 'Lyon',
            'country' => 'France',
            'card_number' => $cardNumber,
            'card_holder' => 'Camille Client',
            'card_expiry' => $expiry,
            'card_cvv' => '123',
        ]);
    }

    protected function assertRedirectsTo(string $location, Response $response): void
    {
        self::assertContains($response->status, [301, 302, 303], 'La réponse devrait être une redirection.');
        self::assertSame($location, $response->header('Location'));
    }

    protected function assertHtmlContains(string $needle, Response $response): void
    {
        self::assertSame(200, $response->status, 'La page devrait être servie avec le statut 200.');
        self::assertStringContainsString($needle, $response->body);
    }
}
