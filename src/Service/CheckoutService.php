<?php

declare(strict_types=1);

namespace TestMe\Service;

use TestMe\Domain\Card;
use TestMe\Domain\Cart;
use TestMe\Domain\PaymentGateway;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\PaymentRepository;
use TestMe\Repository\ProductRepository;
use TestMe\Storage\JsonDatabase;
use TestMe\Support\Clock;

/**
 * Passage de commande : validation, paiement, enregistrement, stock.
 */
final class CheckoutService
{
    public function __construct(
        private readonly JsonDatabase $db,
        private readonly ProductRepository $products,
        private readonly OrderRepository $orders,
        private readonly PaymentRepository $payments,
        private readonly PaymentGateway $gateway,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, string> $shipping
     * @return array{ok: bool, message: string, errors: list<string>, order: array<string, mixed>|null, payment: array<string, mixed>|null}
     */
    public function checkout(array $user, Cart $cart, array $shipping, Card $card): array
    {
        $errors = $this->validateShipping($shipping);
        if ($errors !== []) {
            return $this->failure('Certaines informations de livraison sont incomplètes.', $errors);
        }

        if ($cart->isEmpty()) {
            return $this->failure('Votre panier est vide.', ['Le panier ne contient aucun article.']);
        }

        $issues = $cart->stockIssues();
        if ($issues !== []) {
            $messages = [];
            foreach ($issues as $issue) {
                $messages[] = sprintf(
                    'Stock insuffisant pour %s : %d demandé(s), %d disponible(s).',
                    $issue['product']['name'],
                    $issue['qty'],
                    $issue['stock'],
                );
            }

            return $this->failure('Stock insuffisant.', $messages);
        }

        $totals = $cart->totals();
        $result = $this->gateway->charge($card, $totals['ttc'], $this->clock);
        $now = $this->clock->now();

        $payload = $this->db->transaction(function (array $data) use ($user, $cart, $shipping, $card, $result, $totals, $now): array {
            $sequence = count($data['orders'] ?? []) + 1;
            $existing = array_column($data['orders'] ?? [], 'ref');
            do {
                $ref = sprintf('CMD-%d-%04d', (int) $now->format('Y'), $sequence);
                $sequence++;
            } while (in_array($ref, $existing, true));

            $items = [];
            foreach ($cart->lines() as $line) {
                $items[] = [
                    'product_id' => $line['product']['id'],
                    'sku' => $line['product']['sku'],
                    'name' => $line['product']['name'],
                    'unit_price_cents' => $line['unit_price_cents'],
                    'qty' => $line['qty'],
                ];

                ProductRepository::decrementStock($data, (string) $line['product']['id'], $line['qty']);
            }

            $order = [
                'id' => 'ord_' . bin2hex(random_bytes(6)),
                'ref' => $ref,
                'user_id' => (string) $user['id'],
                'customer_name' => (string) $user['name'],
                'customer_email' => (string) $user['email'],
                'items' => $items,
                'total_ht_cents' => $totals['ht'],
                'tva_cents' => $totals['tva'],
                'total_ttc_cents' => $totals['ttc'],
                'status' => $result->accepted ? OrderRepository::STATUS_PAID : OrderRepository::STATUS_CANCELLED,
                'shipping' => $shipping,
                'created_at' => $now->format('c'),
                'paid_at' => $result->accepted ? $now->format('c') : null,
                'tracking_number' => null,
            ];

            $payment = [
                'id' => 'pay_' . bin2hex(random_bytes(6)),
                'order_id' => $order['id'],
                'order_ref' => $order['ref'],
                'customer_email' => (string) $user['email'],
                'amount_cents' => $totals['ttc'],
                'status' => $result->accepted ? PaymentRepository::STATUS_ACCEPTED : PaymentRepository::STATUS_DECLINED,
                'card_brand' => $result->brand,
                'card_last4' => $result->last4,
                'failure_code' => $result->code,
                'failure_reason' => $result->failureReason(),
                'created_at' => $now->format('c'),
                'reconciled' => false,
            ];

            $data['orders'][] = $order;
            $data['payments'][] = $payment;

            return [$data, ['order' => $order, 'payment' => $payment]];
        });

        return [
            'ok' => $result->accepted,
            'message' => $result->message,
            'errors' => $result->accepted ? [] : [$result->message],
            'order' => $payload['order'],
            'payment' => $payload['payment'],
        ];
    }

    /**
     * Annule une commande payée et remet les articles en stock.
     *
     * @param array<string, mixed> $order
     * @return array<string, mixed>
     */
    public function cancel(array $order): array
    {
        return $this->db->transaction(function (array $data) use ($order): array {
            foreach ($order['items'] as $item) {
                ProductRepository::incrementStock($data, (string) $item['product_id'], (int) $item['qty']);
            }

            foreach ($data['orders'] as $index => $row) {
                if ($row['id'] === $order['id']) {
                    $data['orders'][$index]['status'] = OrderRepository::STATUS_CANCELLED;
                    $order = $data['orders'][$index];
                }
            }

            return [$data, $order];
        });
    }

    /**
     * @param array<string, string> $shipping
     * @return list<string>
     */
    public function validateShipping(array $shipping): array
    {
        $errors = [];

        foreach (['name' => 'nom', 'address' => 'adresse', 'zip' => 'code postal', 'city' => 'ville'] as $field => $label) {
            if (trim((string) ($shipping[$field] ?? '')) === '') {
                $errors[] = sprintf('Le champ « %s » est obligatoire.', $label);
            }
        }

        if (isset($shipping['zip']) && trim($shipping['zip']) !== '' && preg_match('/^\d{5}$/', trim($shipping['zip'])) !== 1) {
            $errors[] = 'Le code postal doit comporter 5 chiffres.';
        }

        return $errors;
    }

    /**
     * @param list<string> $errors
     * @return array{ok: bool, message: string, errors: list<string>, order: null, payment: null}
     */
    private function failure(string $message, array $errors): array
    {
        return ['ok' => false, 'message' => $message, 'errors' => $errors, 'order' => null, 'payment' => null];
    }
}
