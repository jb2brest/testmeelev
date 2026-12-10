<?php

declare(strict_types=1);

namespace TestMe\Repository;

use TestMe\Domain\ProductCatalog;

/**
 * Catalogue produits.
 */
final class ProductRepository extends Repository implements ProductCatalog
{
    protected function collection(): string
    {
        return 'products';
    }

    protected function idPrefix(): string
    {
        return 'prd';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function catalogue(bool $activeOnly = true): array
    {
        $products = array_values(array_filter(
            $this->all(),
            static fn (array $product): bool => !$activeOnly || ($product['active'] ?? true),
        ));

        usort($products, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return $products;
    }

    /**
     * Recherche utilisée par la page catalogue.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $query = '', string $category = '', string $sort = 'nom'): array
    {
        $needle = mb_strtolower(trim($query));
        $products = $this->catalogue();

        if ($needle !== '') {
            $products = array_values(array_filter(
                $products,
                static function (array $product) use ($needle): bool {
                    $haystack = mb_strtolower(
                        $product['name'] . ' ' . $product['description'] . ' ' . $product['sku'] . ' ' . $product['category'],
                    );

                    return str_contains($haystack, $needle);
                },
            ));
        }

        if ($category !== '') {
            $products = array_values(array_filter(
                $products,
                static fn (array $product): bool => (string) $product['category'] === $category,
            ));
        }

        return match ($sort) {
            'prix_croissant' => $this->sortedByPrice($products, false),
            'prix_decroissant' => $this->sortedByPrice($products, true),
            'nom' => $this->sortedByName($products),
            default => $products,
        };
    }

    /** @return list<string> */
    public function categories(): array
    {
        $categories = array_map(
            static fn (array $product): string => (string) $product['category'],
            $this->catalogue(),
        );

        $categories = array_values(array_unique($categories));
        sort($categories);

        return $categories;
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function createProduct(array $attributes): array
    {
        return $this->create([
            'sku' => $attributes['sku'],
            'name' => $attributes['name'],
            'description' => $attributes['description'] ?? '',
            'price_cents' => (int) $attributes['price_cents'],
            'stock' => (int) $attributes['stock'],
            'category' => $attributes['category'] ?? 'Divers',
            'active' => (bool) ($attributes['active'] ?? true),
            'created_at' => $attributes['created_at'] ?? gmdate('c'),
        ]);
    }

    /**
     * Décrémente le stock d'un produit à l'intérieur d'une transaction existante.
     *
     * @param array<string, mixed> $data
     */
    public static function decrementStock(array &$data, string $productId, int $quantity): void
    {
        foreach ($data['products'] ?? [] as $index => $product) {
            if (($product['id'] ?? null) !== $productId) {
                continue;
            }

            $data['products'][$index]['stock'] = max(0, (int) $product['stock'] - $quantity);

            return;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function incrementStock(array &$data, string $productId, int $quantity): void
    {
        foreach ($data['products'] ?? [] as $index => $product) {
            if (($product['id'] ?? null) !== $productId) {
                continue;
            }

            $data['products'][$index]['stock'] = (int) $product['stock'] + $quantity;

            return;
        }
    }

    /**
     * @param list<array<string, mixed>> $products
     * @return list<array<string, mixed>>
     */
    private function sortedByPrice(array $products, bool $descending): array
    {
        usort(
            $products,
            static fn (array $a, array $b): int => $descending
                ? (int) $b['price_cents'] <=> (int) $a['price_cents']
                : (int) $a['price_cents'] <=> (int) $b['price_cents'],
        );

        return $products;
    }

    /**
     * @param list<array<string, mixed>> $products
     * @return list<array<string, mixed>>
     */
    private function sortedByName(array $products): array
    {
        usort($products, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));

        return $products;
    }
}
