<?php

declare(strict_types=1);

namespace TestMe\Repository;

final class PaymentRepository extends Repository
{
    public const STATUS_ACCEPTED = 'accepte';
    public const STATUS_DECLINED = 'refuse';

    protected function collection(): string
    {
        return 'payments';
    }

    protected function idPrefix(): string
    {
        return 'pay';
    }

    /** @return list<array<string, mixed>> */
    public function ofOrder(string $orderId): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $payment): bool => ($payment['order_id'] ?? null) === $orderId,
        ));
    }

    /** @return list<array<string, mixed>> */
    public function accepted(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $payment): bool => ($payment['status'] ?? '') === self::STATUS_ACCEPTED,
        ));
    }

    /** @return list<array<string, mixed>> */
    public function declined(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $payment): bool => ($payment['status'] ?? '') === self::STATUS_DECLINED,
        ));
    }

    /** Total encaissé sur les paiements acceptés. */
    public function totalAcceptedCents(): int
    {
        $total = 0;
        foreach ($this->accepted() as $payment) {
            $total += (int) $payment['amount_cents'];
        }

        return $total;
    }

    /** Nombre de paiements refusés (indicateur de fiabilité). */
    public function declineRate(): float
    {
        $all = $this->all();
        if ($all === []) {
            return 0.0;
        }

        return count($this->declined()) / count($all);
    }
}
