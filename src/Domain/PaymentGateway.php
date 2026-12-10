<?php

declare(strict_types=1);

namespace TestMe\Domain;

use TestMe\Support\Clock;

/**
 * Passerelle de paiement simulée.
 *
 * Aucune vraie banque n'est contactée : deux cartes de test sont reconnues,
 * toutes les autres sont refusées. Les règles de validation (Luhn, date
 * d'expiration, cryptogramme) sont appliquées avant la décision bancaire.
 */
final class PaymentGateway
{
    /** Carte de test qui est toujours acceptée. */
    public const CARD_ACCEPTED = '4242424242424242';

    /** Carte de test qui est toujours refusée par la banque. */
    public const CARD_DECLINED = '4000000000000002';

    public function charge(Card $card, int $amountCents, Clock $clock): PaymentResult
    {
        if (!$card->hasValidNumber()) {
            return $this->refusal($card, 'carte_invalide', 'Le numéro de carte est invalide.');
        }

        if (!$card->hasValidExpiryFormat()) {
            return $this->refusal($card, 'carte_expiree', 'La date d’expiration doit être au format MM/AA.');
        }

        if ($card->isExpired($clock)) {
            return $this->refusal($card, 'carte_expiree', 'La carte est expirée.');
        }

        if (!$card->hasValidCvv()) {
            return $this->refusal($card, 'cvv_invalide', 'Le cryptogramme visuel est invalide.');
        }

        if ($amountCents <= 0) {
            return $this->refusal($card, 'montant_invalide', 'Le montant à payer doit être supérieur à zéro.');
        }

        if ($card->number === self::CARD_DECLINED) {
            return $this->refusal($card, 'refus_banque', 'Paiement refusé par la banque : provision insuffisante.');
        }

        if ($card->number === self::CARD_ACCEPTED) {
            return new PaymentResult(
                true,
                'ok',
                'Paiement accepté.',
                $card->last4(),
                $card->brand(),
            );
        }

        return $this->refusal($card, 'carte_inconnue', 'Carte inconnue : utilisez une carte de test.');
    }

    private function refusal(Card $card, string $code, string $message): PaymentResult
    {
        return new PaymentResult(false, $code, $message, $card->last4(), $card->brand());
    }
}
