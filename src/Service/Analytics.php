<?php

declare(strict_types=1);

namespace TestMe\Service;

use TestMe\Repository\OrderRepository;
use TestMe\Storage\JsonDatabase;

/**
 * Indicateurs issus des commandes, calculés à la demande.
 */
final class Analytics
{
    public function __construct(private readonly JsonDatabase $db)
    {
    }

    /** Quantité totale vendue pour un produit (commandes payées et suivantes). */
    public function soldQuantity(string $productId): int
    {
        $data = $this->db->read();
        $paidStatuses = [
            OrderRepository::STATUS_PAID,
            OrderRepository::STATUS_PREPARING,
            OrderRepository::STATUS_SHIPPED,
            OrderRepository::STATUS_DELIVERED,
        ];

        $total = 0;
        foreach ($data['orders'] ?? [] as $order) {
            if (!in_array($order['status'] ?? '', $paidStatuses, true)) {
                continue;
            }
            foreach ($order['items'] ?? [] as $item) {
                if (($item['product_id'] ?? null) === $productId) {
                    $total += (int) $item['qty'];
                }
            }
        }

        return $total;
    }

    /** @return array<string, int> Chiffre d'affaires HT par mois (AAAA-MM). */
    public function revenueByMonth(): array
    {
        $data = $this->db->read();
        $paidStatuses = [
            OrderRepository::STATUS_PAID,
            OrderRepository::STATUS_PREPARING,
            OrderRepository::STATUS_SHIPPED,
            OrderRepository::STATUS_DELIVERED,
        ];

        $revenue = [];
        foreach ($data['orders'] ?? [] as $order) {
            if (!in_array($order['status'] ?? '', $paidStatuses, true)) {
                continue;
            }
            $month = substr((string) $order['created_at'], 0, 7);
            $revenue[$month] = ($revenue[$month] ?? 0) + (int) $order['total_ht_cents'];
        }

        ksort($revenue);

        return $revenue;
    }
}
