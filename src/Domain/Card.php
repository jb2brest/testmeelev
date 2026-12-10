<?php

declare(strict_types=1);

namespace TestMe\Domain;

use TestMe\Support\Clock;

/**
 * Carte bancaire saisie au moment du paiement.
 *
 * Seuls les 4 derniers chiffres sont conservés en base : le numéro complet ne
 * doit jamais être stocké.
 */
final class Card
{
    private function __construct(
        public readonly string $number,
        public readonly string $holder,
        public readonly string $expiry,
        public readonly string $cvv,
    ) {
    }

    public static function fromInput(string $number, string $holder, string $expiry, string $cvv): self
    {
        return new self(
            preg_replace('/\D+/', '', $number) ?? '',
            trim($holder),
            trim($expiry),
            preg_replace('/\D+/', '', $cvv) ?? '',
        );
    }

    public function last4(): string
    {
        return substr($this->number, -4);
    }

    public function brand(): string
    {
        return match (true) {
            str_starts_with($this->number, '4') => 'Visa',
            str_starts_with($this->number, '51'), str_starts_with($this->number, '52'),
            str_starts_with($this->number, '53'), str_starts_with($this->number, '54'),
            str_starts_with($this->number, '55') => 'Mastercard',
            default => 'Inconnue',
        };
    }

    /** Contrôle de la clé de contrôle de Luhn. */
    public function hasValidNumber(): bool
    {
        if (strlen($this->number) < 13 || strlen($this->number) > 19 || !ctype_digit($this->number)) {
            return false;
        }

        $sum = 0;
        $double = false;
        for ($i = strlen($this->number) - 1; $i >= 0; $i--) {
            $digit = (int) $this->number[$i];
            if ($double) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
            $double = !$double;
        }

        return $sum % 10 === 0;
    }

    public function hasValidCvv(): bool
    {
        return preg_match('/^\d{3,4}$/', $this->cvv) === 1;
    }

    /** Format attendu : MM/AA. */
    public function hasValidExpiryFormat(): bool
    {
        return preg_match('#^(0[1-9]|1[0-2])/\d{2}$#', $this->expiry) === 1;
    }

    /**
     * Une carte est expirée si sa date de fin de validité (dernier jour du mois)
     * est antérieure à la date du jour.
     */
    public function isExpired(Clock $clock): bool
    {
        if (!$this->hasValidExpiryFormat()) {
            return true;
        }

        [$month, $year] = explode('/', $this->expiry);
        $expiration = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            sprintf('20%s-%s-01', $year, $month),
            new \DateTimeZone('UTC'),
        );
        if ($expiration === false) {
            return true;
        }

        $endOfMonth = $expiration->modify('last day of this month')->setTime(23, 59, 59);

        return $endOfMonth < $clock->now();
    }
}
