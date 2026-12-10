<?php

declare(strict_types=1);

/**
 * Fonctions utilitaires utilisées dans les gabarits.
 */

use TestMe\Repository\OrderRepository;
use TestMe\Support\Money;
use TestMe\Support\Url;

/**
 * Échappe une valeur pour un contexte HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formate un montant en centimes (1 234,56 €).
 */
function money(int $cents): string
{
    return Money::format($cents);
}

/**
 * URL interne de l'application, préfixée par le chemin d'installation.
 * Usage côté PHP : url('/produits')
 */
function url(string $path): string
{
    return Url::to($path);
}

/**
 * Même chose, échappée pour être insérée dans un attribut HTML :
 * href="<?= u('/produits') ?>"
 */
function u(string $path): string
{
    return htmlspecialchars(Url::to($path), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Libellé français d'un statut de commande.
 */
function status_label(string $status): string
{
    return OrderRepository::label($status);
}

/**
 * Classe CSS d'un badge de statut.
 */
function status_class(string $status): string
{
    return 'badge badge-' . str_replace('_', '-', $status);
}
