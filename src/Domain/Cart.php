<?php

declare(strict_types=1);

namespace TestMe\Domain;

/**
 * Panier d'achat du client, conservé en session sous la forme { productId: quantité }.
 */
final class Cart
{
    /** @var array<string, int> */
    private array $quantities = [];

    public function __construct(private readonly ProductCatalog $catalog)
    {
    }

    /** @param array<string, mixed> $stored */
    public static function fromSession(ProductCatalog $catalog, array $stored): self
    {
        $cart = new self($catalog);
        foreach ($stored as $productId => $qty) {
            if (is_string($productId) && is_numeric($qty)) {
                $cart->quantities[$productId] = (int) $qty;
            }
        }

        return $cart;
    }

    /** Ajoute un produit au panier (ou augmente la quantité déjà présente). */
    public function add(string $productId, int $quantity = 1): void
    {
        $this->quantities[$productId] = ($this->quantities[$productId] ?? 0) + $quantity;
    }

    public function setQuantity(string $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            unset($this->quantities[$productId]);

            return;
        }

        $this->quantities[$productId] = $quantity;
    }

    public function remove(string $productId): void
    {
        unset($this->quantities[$productId]);
    }

    public function clear(): void
    {
        $this->quantities = [];
    }

    /** @return array<string, int> */
    public function quantities(): array
    {
        return $this->quantities;
    }

    public function isEmpty(): bool
    {
        return $this->lines() === [];
    }

    /** Nombre total d'articles (toutes lignes confondues). */
    public function itemCount(): int
    {
        return array_sum($this->quantities);
    }

    /**
     * Lignes du panier enrichies du produit courant.
     *
     * @return list<array{product: array<string, mixed>, qty: int, unit_price_cents: int, line_ht_cents: int}>
     */
    public function lines(): array
    {
        $lines = [];
        foreach ($this->quantities as $productId => $qty) {
            $product = $this->catalog->find($productId);
            if ($product === null || !($product['active'] ?? true)) {
                continue;
            }

            $unit = (int) $product['price_cents'];
            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'unit_price_cents' => $unit,
                'line_ht_cents' => $unit * $qty,
            ];
        }

        return $lines;
    }

    /**
     * @return array{ht: int, tva: int, ttc: int}
     */
    public function totals(): array
    {
        $ht = 0;
        $tva = 0;
        foreach ($this->lines() as $line) {
            $ht += $line['line_ht_cents'];
            $tva += Pricing::tvaForLine($line['line_ht_cents']);
        }

        return ['ht' => $ht, 'tva' => $tva, 'ttc' => $ht + $tva];
    }

    /**
     * Lignes dont la quantité dépasse le stock disponible.
     *
     * @return list<array{product: array<string, mixed>, qty: int, stock: int}>
     */
    public function stockIssues(): array
    {
        $issues = [];
        foreach ($this->lines() as $line) {
            $stock = (int) $line['product']['stock'];
            if ($line['qty'] > $stock) {
                $issues[] = ['product' => $line['product'], 'qty' => $line['qty'], 'stock' => $stock];
            }
        }

        return $issues;
    }

    /** @return array<string, int> */
    public function toSession(): array
    {
        return $this->quantities;
    }
}
