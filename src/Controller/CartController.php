<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\ProductRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\CartSession;
use TestMe\Service\Flash;

final class CartController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly CartSession $cartSession,
        private readonly ProductRepository $products,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params): Response
    {
        $cart = $this->cartSession->cart();

        return $this->page($request, 'panier/index', [
            'title' => 'Mon panier — Test Me',
            'lignes' => $cart->lines(),
            'totaux' => $cart->totals(),
            'problemesStock' => $cart->stockIssues(),
            'nbArticles' => $cart->itemCount(),
        ]);
    }

    /** @param array<string, string> $params */
    public function add(Request $request, array $params): Response
    {
        $productId = $request->inputString('product_id');
        $quantity = (int) $request->input('quantite', 1);
        $product = $this->products->find($productId);

        if ($product === null || !($product['active'] ?? true)) {
            $this->flash->error('Ce produit n’est pas disponible à la vente.');

            return Response::redirect(url('/produits'));
        }

        $cart = $this->cartSession->cart();
        $cart->add($productId, $quantity);
        $this->cartSession->save($cart);

        $this->flash->success(sprintf('« %s » a été ajouté à votre panier.', $product['name']));

        return Response::redirect(url('/panier'));
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        $productId = $request->inputString('product_id');
        $quantity = (int) $request->input('quantite', 1);

        $cart = $this->cartSession->cart();
        $cart->setQuantity($productId, $quantity);
        $this->cartSession->save($cart);

        $this->flash->success('Panier mis à jour.');

        return Response::redirect(url('/panier'));
    }

    /** @param array<string, string> $params */
    public function remove(Request $request, array $params): Response
    {
        $cart = $this->cartSession->cart();
        $cart->remove($request->inputString('product_id'));
        $this->cartSession->save($cart);

        $this->flash->success('Article retiré du panier.');

        return Response::redirect(url('/panier'));
    }

    /** @param array<string, string> $params */
    public function clear(Request $request, array $params): Response
    {
        $this->cartSession->clear();
        $this->flash->info('Votre panier est vide.');

        return Response::redirect(url('/panier'));
    }
}
