<?php

declare(strict_types=1);

namespace TestMe;

use TestMe\Controller\AccountingController;
use TestMe\Controller\AdminController;
use TestMe\Controller\AuthController;
use TestMe\Controller\CartController;
use TestMe\Controller\CatalogueController;
use TestMe\Controller\CheckoutController;
use TestMe\Controller\HomeController;
use TestMe\Controller\ShippingController;
use TestMe\Domain\PaymentGateway;
use TestMe\Http\Kernel;
use TestMe\Http\PageRenderer;
use TestMe\Http\Router;
use TestMe\Http\SessionStore;
use TestMe\Http\View;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\PaymentRepository;
use TestMe\Repository\ProductRepository;
use TestMe\Repository\UserRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Analytics;
use TestMe\Service\Auth;
use TestMe\Service\CartSession;
use TestMe\Service\CheckoutService;
use TestMe\Service\Flash;
use TestMe\Storage\JsonDatabase;
use TestMe\Support\Clock;
use TestMe\Support\SystemClock;
use TestMe\Support\Url;

/**
 * Assemblage de l'application : services, contrôleurs et table de routage.
 *
 * Les tests automatisés instancient cette classe avec une base temporaire,
 * une session en mémoire et une horloge figée, puis appellent kernel->handle().
 */
final class Application
{
    public readonly JsonDatabase $db;
    public readonly ProductRepository $products;
    public readonly UserRepository $users;
    public readonly OrderRepository $orders;
    public readonly PaymentRepository $payments;
    public readonly Analytics $analytics;
    public readonly CartSession $cartSession;
    public readonly CheckoutService $checkout;
    public readonly Auth $auth;
    public readonly Csrf $csrf;
    public readonly Flash $flash;
    public readonly Router $router;
    public readonly Kernel $kernel;

    public function __construct(
        string $dataPath,
        SessionStore $session,
        ?Clock $clock = null,
        ?string $viewsPath = null,
        string $basePath = '',
    ) {
        $clock ??= new SystemClock();
        $viewsPath ??= dirname(__DIR__) . '/views';

        // Préfixe des URL : "" à la racine du domaine, "/testme/public" dans un sous-dossier.
        Url::setBase($basePath);

        $this->db = new JsonDatabase($dataPath);
        $this->products = new ProductRepository($this->db);
        $this->users = new UserRepository($this->db);
        $this->orders = new OrderRepository($this->db);
        $this->payments = new PaymentRepository($this->db);
        $this->analytics = new Analytics($this->db);

        $this->auth = new Auth($this->users, $session, $clock);
        $this->csrf = new Csrf($session);
        $this->flash = new Flash($session);
        $this->cartSession = new CartSession($this->products, $session);
        $this->checkout = new CheckoutService(
            $this->db,
            $this->products,
            $this->orders,
            $this->payments,
            new PaymentGateway(),
            $clock,
        );

        $renderer = new PageRenderer(new View($viewsPath), $this->auth, $this->csrf, $this->flash);

        $home = new HomeController($renderer, $this->auth, $this->flash, $this->csrf, $this->products, $this->orders, $this->analytics);
        $catalogue = new CatalogueController($renderer, $this->auth, $this->flash, $this->csrf, $this->products, $this->analytics);
        $auth = new AuthController($renderer, $this->auth, $this->flash, $this->csrf);
        $cart = new CartController($renderer, $this->auth, $this->flash, $this->csrf, $this->cartSession, $this->products);
        $checkout = new CheckoutController($renderer, $this->auth, $this->flash, $this->csrf, $this->cartSession, $this->checkout, $this->orders);
        $admin = new AdminController(
            $renderer,
            $this->auth,
            $this->flash,
            $this->csrf,
            $this->products,
            $this->users,
            $this->orders,
            $this->payments,
            $this->checkout,
            $clock,
        );
        $accounting = new AccountingController($renderer, $this->auth, $this->flash, $this->csrf, $this->payments, $this->orders);
        $shipping = new ShippingController($renderer, $this->auth, $this->flash, $this->csrf, $this->orders, $clock);

        $this->router = new Router();

        // --- Espace public : aucune authentification -----------------------
        $this->router->get('/', $home->index(...));
        $this->router->get('/produits', $catalogue->index(...));
        $this->router->get('/produit/{id}', $catalogue->show(...));
        $this->router->get('/connexion', $auth->loginForm(...));
        $this->router->post('/connexion', $auth->login(...));
        $this->router->get('/inscription', $auth->registerForm(...));
        $this->router->post('/inscription', $auth->register(...));

        // --- Client connecté ----------------------------------------------
        $this->router->post('/deconnexion', $auth->logout(...), []);
        $this->router->get('/panier', $cart->index(...), []);
        $this->router->post('/panier/ajouter', $cart->add(...), []);
        $this->router->post('/panier/modifier', $cart->update(...), []);
        $this->router->post('/panier/supprimer', $cart->remove(...), []);
        $this->router->post('/panier/vider', $cart->clear(...), []);
        $this->router->get('/commande', $checkout->form(...), []);
        $this->router->post('/commande', $checkout->submit(...), []);
        $this->router->get('/commande/{ref}', $checkout->show(...), []);
        $this->router->get('/mes-commandes', $checkout->myOrders(...), []);

        // --- Administrateur -----------------------------------------------
        $this->router->get('/admin', $admin->dashboard(...), ['admin']);
        $this->router->get('/admin/produits', $admin->products(...), ['admin']);
        $this->router->get('/admin/produits/nouveau', $admin->createForm(...), ['admin']);
        $this->router->post('/admin/produits', $admin->store(...), ['admin']);
        $this->router->get('/admin/produits/{id}/edition', $admin->editForm(...), ['admin']);
        $this->router->post('/admin/produits/{id}', $admin->update(...), ['admin']);
        $this->router->post('/admin/produits/{id}/supprimer', $admin->destroy(...), ['admin']);
        $this->router->get('/admin/utilisateurs', $admin->users(...), ['admin']);
        $this->router->get('/admin/commandes', $admin->orders(...), ['admin']);
        $this->router->post('/admin/commandes/{ref}/statut', $admin->changeOrderStatus(...), ['admin']);

        // --- Comptable ------------------------------------------------------
        $this->router->get('/comptabilite', $accounting->index(...), ['comptable']);
        $this->router->post('/comptabilite/paiements/{id}/rapprocher', $accounting->reconcile(...), ['comptable']);
        $this->router->get('/comptabilite/export.csv', $accounting->export(...), ['comptable']);

        // --- Expéditeur ------------------------------------------------------
        $this->router->get('/expedition', $shipping->index(...), []);
        $this->router->post('/expedition/{ref}/expedier', $shipping->ship(...), []);
        $this->router->post('/expedition/{ref}/livrer', $shipping->deliver(...), []);

        $this->kernel = new Kernel($this->router, $this->auth, $this->csrf, $this->flash, $renderer);
    }
}
