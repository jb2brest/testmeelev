<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\PaymentRepository;
use TestMe\Repository\ProductRepository;
use TestMe\Repository\UserRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\CheckoutService;
use TestMe\Service\Flash;
use TestMe\Support\Clock;
use TestMe\Support\Money;

/**
 * Espace administrateur : produits, comptes, commandes.
 */
final class AdminController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly ProductRepository $products,
        private readonly UserRepository $users,
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly CheckoutService $checkout,
        private readonly Clock $clock,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function dashboard(Request $request, array $params): Response
    {
        return $this->page($request, 'admin/dashboard', [
            'title' => 'Administration — Test Me',
            'nbProduits' => count($this->products->catalogue(false)),
            'nbProduitsActifs' => count($this->products->catalogue()),
            'nbClients' => count($this->users->byRole('client')),
            'nbCommandes' => count($this->orders->all()),
            'chiffreAffaires' => $this->payments->totalAcceptedCents(),
            'tauxRefus' => $this->payments->declineRate(),
            'dernieresCommandes' => $this->orders->latest(8),
        ]);
    }

    /** @param array<string, string> $params */
    public function products(Request $request, array $params): Response
    {
        return $this->page($request, 'admin/produits/index', [
            'title' => 'Produits — Administration',
            'produits' => $this->products->catalogue(false),
        ]);
    }

    /** @param array<string, string> $params */
    public function createForm(Request $request, array $params): Response
    {
        return $this->page($request, 'admin/produits/formulaire', [
            'title' => 'Nouveau produit — Administration',
            'produit' => ['id' => '', 'sku' => '', 'name' => '', 'description' => '', 'price_cents' => 0, 'stock' => 0, 'category' => 'Divers', 'active' => true],
            'erreurs' => [],
            'action' => '/admin/produits',
        ]);
    }

    /** @param array<string, string> $params */
    public function editForm(Request $request, array $params): Response
    {
        $product = $this->products->find((string) ($params['id'] ?? ''));
        if ($product === null) {
            return $this->notFound($request, 'Ce produit n’existe pas.');
        }

        return $this->page($request, 'admin/produits/formulaire', [
            'title' => 'Modifier un produit — Administration',
            'produit' => $product,
            'erreurs' => [],
            'action' => '/admin/produits/' . $product['id'],
        ]);
    }

    /** @param array<string, string> $params */
    public function store(Request $request, array $params): Response
    {
        return $this->save($request, null);
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        $product = $this->products->find((string) ($params['id'] ?? ''));
        if ($product === null) {
            return $this->notFound($request, 'Ce produit n’existe pas.');
        }

        return $this->save($request, $product);
    }

    /** @param array<string, string> $params */
    public function destroy(Request $request, array $params): Response
    {
        $product = $this->products->find((string) ($params['id'] ?? ''));
        if ($product === null) {
            $this->flash->error('Produit introuvable.');

            return Response::redirect(url('/admin/produits'));
        }

        $this->products->delete((string) $product['id']);
        $this->flash->success(sprintf('Le produit « %s » a été supprimé.', $product['name']));

        return Response::redirect(url('/admin/produits'));
    }

    /** @param array<string, string> $params */
    public function users(Request $request, array $params): Response
    {
        return $this->page($request, 'admin/utilisateurs', [
            'title' => 'Comptes — Administration',
            'utilisateurs' => $this->users->all(),
        ]);
    }

    /** @param array<string, string> $params */
    public function orders(Request $request, array $params): Response
    {
        return $this->page($request, 'admin/commandes', [
            'title' => 'Commandes — Administration',
            'commandes' => $this->orders->latest(50),
        ]);
    }

    /** @param array<string, string> $params */
    public function changeOrderStatus(Request $request, array $params): Response
    {
        $order = $this->orders->findByRef((string) ($params['ref'] ?? ''));
        if ($order === null) {
            $this->flash->error('Commande introuvable.');

            return Response::redirect(url('/admin/commandes'));
        }

        $status = $request->inputString('statut');
        if (!array_key_exists($status, OrderRepository::statuses())) {
            $this->flash->error('Statut inconnu.');

            return Response::redirect(url('/admin/commandes'));
        }

        if ($status === OrderRepository::STATUS_CANCELLED && $order['status'] !== OrderRepository::STATUS_CANCELLED) {
            $order = $this->checkout->cancel($order);
        } else {
            $order = $this->orders->update((string) $order['id'], static fn (array $row): array => ['status' => $status] + $row) ?? $order;
        }

        $this->flash->success(sprintf('Commande %s : statut mis à jour (%s).', $order['ref'], OrderRepository::label((string) $order['status'])));

        return Response::redirect(url('/admin/commandes'));
    }

    /**
     * @param array<string, mixed>|null $existing
     */
    private function save(Request $request, ?array $existing): Response
    {
        $attributes = [
            'sku' => strtoupper($request->inputString('sku')),
            'name' => $request->inputString('name'),
            'description' => $request->inputString('description'),
            'price_cents' => Money::toCents($request->inputString('prix')),
            'stock' => (int) $request->input('stock', 0),
            'category' => $request->inputString('category', 'Divers'),
            'active' => $request->input('active') !== null,
        ];

        $errors = $this->validateProduct($attributes, $existing);
        if ($errors !== []) {
            return $this->page($request, 'admin/produits/formulaire', [
                'title' => $existing === null ? 'Nouveau produit — Administration' : 'Modifier un produit — Administration',
                'produit' => array_merge($existing ?? ['id' => ''], $attributes, ['price_cents' => $attributes['price_cents']]),
                'erreurs' => $errors,
                'action' => $existing === null ? '/admin/produits' : '/admin/produits/' . $existing['id'],
            ], 422);
        }

        if ($existing === null) {
            $product = $this->products->createProduct($attributes + ['created_at' => $this->clock->now()->format('c')]);
            $this->flash->success(sprintf('Le produit « %s » a été créé.', $product['name']));
        } else {
            $product = $this->products->update((string) $existing['id'], static fn (array $row): array => $attributes + $row) ?? $existing;
            $this->flash->success(sprintf('Le produit « %s » a été modifié.', $product['name']));
        }

        return Response::redirect(url('/admin/produits'));
    }

    /**
     * @param array<string, mixed> $attributes
     * @return list<string>
     */
    private function validateProduct(array $attributes, ?array $existing): array
    {
        $errors = [];

        if (mb_strlen((string) $attributes['name']) < 3) {
            $errors[] = 'Le nom du produit doit contenir au moins 3 caractères.';
        }

        if ($attributes['sku'] === '') {
            $errors[] = 'La référence (SKU) est obligatoire.';
        } else {
            foreach ($this->products->all() as $product) {
                if (strtoupper((string) $product['sku']) === $attributes['sku'] && $product['id'] !== ($existing['id'] ?? null)) {
                    $errors[] = 'Cette référence est déjà utilisée par un autre produit.';
                    break;
                }
            }
        }

        if ($attributes['price_cents'] <= 0) {
            $errors[] = 'Le prix doit être un montant positif (ex. 19,90).';
        }

        if ($attributes['stock'] < 0) {
            $errors[] = 'Le stock ne peut pas être négatif.';
        }

        return $errors;
    }
}
