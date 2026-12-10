<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Domain\Card;
use TestMe\Domain\Cart;
use TestMe\Domain\PaymentGateway;
use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\OrderRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\CartSession;
use TestMe\Service\CheckoutService;
use TestMe\Service\Flash;

final class CheckoutController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly CartSession $cartSession,
        private readonly CheckoutService $checkout,
        private readonly OrderRepository $orders,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function form(Request $request, array $params): Response
    {
        $cart = $this->cartSession->cart();
        if ($cart->isEmpty()) {
            $this->flash->info('Ajoutez au moins un article avant de commander.');

            return Response::redirect(url('/panier'));
        }

        $user = $this->auth->user() ?? [];

        return $this->renderForm($request, $cart, [
            'livraison' => [
                'name' => (string) ($user['name'] ?? ''),
                'address' => '',
                'zip' => '',
                'city' => '',
            ],
            'carte' => ['holder' => (string) ($user['name'] ?? ''), 'number' => '', 'expiry' => '', 'cvv' => ''],
            'erreurs' => [],
        ]);
    }

    /** @param array<string, string> $params */
    public function submit(Request $request, array $params): Response
    {
        $cart = $this->cartSession->cart();
        if ($cart->isEmpty()) {
            $this->flash->info('Ajoutez au moins un article avant de commander.');

            return Response::redirect(url('/panier'));
        }

        $shipping = [
            'name' => $request->inputString('name'),
            'address' => $request->inputString('address'),
            'zip' => $request->inputString('zip'),
            'city' => $request->inputString('city'),
            'country' => $request->inputString('country', 'France'),
        ];

        $card = Card::fromInput(
            $request->inputString('card_number'),
            $request->inputString('card_holder'),
            $request->inputString('card_expiry'),
            $request->inputString('card_cvv'),
        );

        $user = $this->auth->user();
        if ($user === null) {
            return Response::redirect(url('/connexion?suite=/commande'));
        }

        $result = $this->checkout->checkout($user, $cart, $shipping, $card);

        if (!$result['ok'] || $result['order'] === null) {
            return $this->renderForm($request, $cart, [
                'livraison' => $shipping,
                'carte' => [
                    'holder' => $card->holder,
                    'number' => '',
                    'expiry' => $card->expiry,
                    'cvv' => '',
                ],
                'erreurs' => $result['errors'],
            ], 422);
        }

        $this->cartSession->clear();
        $this->flash->success(sprintf('Commande %s enregistrée : %s', $result['order']['ref'], $result['message']));

        return Response::redirect(url('/commande/' . $result['order']['ref']));
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        $order = $this->orders->findByRef($params['ref'] ?? '');
        if ($order === null) {
            return $this->notFound($request, 'Cette commande n’existe pas.');
        }

        $user = $this->auth->user();
        $isOwner = $user !== null && $order['user_id'] === $user['id'];
        $isStaff = $this->auth->hasRole('admin', 'comptable', 'expediteur');

        if (!$isOwner && !$isStaff) {
            return $this->renderer->renderError(
                $request,
                403,
                'Accès refusé',
                'Cette commande appartient à un autre client.',
            );
        }

        return $this->page($request, 'commande/confirmation', [
            'title' => 'Commande ' . $order['ref'] . ' — Test Me',
            'commande' => $order,
        ]);
    }

    /** @param array<string, string> $params */
    public function myOrders(Request $request, array $params): Response
    {
        $user = $this->auth->user();
        if ($user === null) {
            return Response::redirect(url('/connexion?suite=/mes-commandes'));
        }

        return $this->page($request, 'commande/mes-commandes', [
            'title' => 'Mes commandes — Test Me',
            'commandes' => $this->orders->ofUser((string) $user['id']),
        ]);
    }

    /**
     * @param array{livraison: array<string, string>, carte: array<string, string>, erreurs: list<string>} $values
     */
    private function renderForm(Request $request, Cart $cart, array $values, int $status = 200): Response
    {
        return $this->page($request, 'commande/formulaire', [
            'title' => 'Paiement — Test Me',
            'lignes' => $cart->lines(),
            'totaux' => $cart->totals(),
            'livraison' => $values['livraison'],
            'carte' => $values['carte'],
            'erreurs' => $values['erreurs'],
            'carteAcceptee' => PaymentGateway::CARD_ACCEPTED,
            'carteRefusee' => PaymentGateway::CARD_DECLINED,
        ], $status);
    }
}
