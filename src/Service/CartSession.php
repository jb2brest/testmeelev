<?php

declare(strict_types=1);

namespace TestMe\Service;

use TestMe\Domain\Cart;
use TestMe\Http\SessionStore;
use TestMe\Repository\ProductRepository;

/**
 * Sérialise le panier dans la session utilisateur.
 */
final class CartSession
{
    private const KEY = 'cart';

    public function __construct(
        private readonly ProductRepository $products,
        private readonly SessionStore $session,
    ) {
    }

    public function cart(): Cart
    {
        $stored = $this->session->get(self::KEY, []);

        return Cart::fromSession($this->products, is_array($stored) ? $stored : []);
    }

    public function save(Cart $cart): void
    {
        $this->session->set(self::KEY, $cart->toSession());
    }

    public function clear(): void
    {
        $this->session->remove(self::KEY);
    }
}
