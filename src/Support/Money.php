<?php

declare(strict_types=1);

namespace TestMe\Support;

final class Money
{
    /**
     * Formate un montant en centimes à la française : 123456 -> "1 234,56 €".
     */
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ') . ' €';
    }

    /**
     * Convertit une saisie utilisateur ("12,50", "12.5") en centimes.
     */
    public static function toCents(string $input): int
    {
        $normalized = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($input));
        if ($normalized === '' || !is_numeric($normalized)) {
            return 0;
        }

        return (int) round((float) $normalized * 100);
    }
}
