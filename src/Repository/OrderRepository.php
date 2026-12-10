<?php

declare(strict_types=1);

namespace TestMe\Repository;

final class OrderRepository extends Repository
{
    public const STATUS_PENDING = 'en_attente_paiement';
    public const STATUS_PAID = 'payee';
    public const STATUS_PREPARING = 'en_preparation';
    public const STATUS_SHIPPED = 'expediee';
    public const STATUS_DELIVERED = 'livree';
    public const STATUS_CANCELLED = 'annulee';

    /**
     * Libellés affichés dans l'interface.
     *
     * @return array<string, string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'En attente de paiement',
            self::STATUS_PAID => 'Payée',
            self::STATUS_PREPARING => 'En préparation',
            self::STATUS_SHIPPED => 'Expédiée',
            self::STATUS_DELIVERED => 'Livrée',
            self::STATUS_CANCELLED => 'Annulée',
        ];
    }

    public static function label(string $status): string
    {
        return self::statuses()[$status] ?? $status;
    }

    protected function collection(): string
    {
        return 'orders';
    }

    protected function idPrefix(): string
    {
        return 'ord';
    }

    /** @return array<string, mixed>|null */
    public function findByRef(string $ref): ?array
    {
        foreach ($this->all() as $order) {
            if (($order['ref'] ?? null) === $ref) {
                return $order;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public function ofUser(string $userId): array
    {
        return $this->sorted(array_values(array_filter(
            $this->all(),
            static fn (array $order): bool => ($order['user_id'] ?? null) === $userId,
        )));
    }

    /** @return list<array<string, mixed>> */
    public function withStatuses(string ...$statuses): array
    {
        return $this->sorted(array_values(array_filter(
            $this->all(),
            static fn (array $order): bool => in_array($order['status'] ?? '', $statuses, true),
        )));
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 10): array
    {
        return array_slice($this->sorted($this->all()), 0, $limit);
    }

    /**
     * Référence de commande lisible : CMD-AAAA-0001.
     */
    public function nextRef(int $year): string
    {
        $sequence = count($this->all()) + 1;
        do {
            $ref = sprintf('CMD-%d-%04d', $year, $sequence);
            $sequence++;
        } while ($this->findByRef($ref) !== null);

        return $ref;
    }

    /**
     * @param list<array<string, mixed>> $orders
     * @return list<array<string, mixed>>
     */
    private function sorted(array $orders): array
    {
        usort(
            $orders,
            static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')),
        );

        return $orders;
    }
}
