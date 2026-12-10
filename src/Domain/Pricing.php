<?php

declare(strict_types=1);

namespace TestMe\Domain;

/**
 * Règles de prix de la boutique.
 */
final class Pricing
{
    /** Taux de TVA appliqué à toutes les ventes (20 %). */
    public const TVA_RATE = 0.20;

    /** TVA d'une ligne de commande, arrondie au centime. */
    public static function tvaForLine(int $lineHtCents): int
    {
        return (int) round($lineHtCents * self::TVA_RATE);
    }

    /** TVA d'un total HT (règle correcte, utilisée par le module comptable). */
    public static function tvaForTotal(int $totalHtCents): int
    {
        return (int) round($totalHtCents * self::TVA_RATE);
    }
}
