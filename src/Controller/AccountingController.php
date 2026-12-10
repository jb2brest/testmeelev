<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Domain\Pricing;
use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\PaymentRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

/**
 * Espace comptable : suivi des encaissements, TVA et rapprochement bancaire.
 */
final class AccountingController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly PaymentRepository $payments,
        private readonly OrderRepository $orders,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params): Response
    {
        $payments = $this->payments->all();
        usort($payments, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        $totalHt = 0;
        $totalTva = 0;
        foreach ($this->payments->accepted() as $payment) {
            $order = $this->orders->find((string) $payment['order_id']);
            if ($order === null) {
                continue;
            }
            $totalHt += (int) $order['total_ht_cents'];
            $totalTva += Pricing::tvaForTotal((int) $order['total_ht_cents']);
        }

        return $this->page($request, 'comptabilite/index', [
            'title' => 'Comptabilité — Test Me',
            'paiements' => $payments,
            'totalEncaisse' => $this->payments->totalAcceptedCents(),
            'totalHt' => $totalHt,
            'totalTva' => $totalTva,
            'tauxRefus' => $this->payments->declineRate(),
            'nonRapproches' => count(array_filter(
                $this->payments->accepted(),
                static fn (array $payment): bool => !($payment['reconciled'] ?? false),
            )),
        ]);
    }

    /** @param array<string, string> $params */
    public function reconcile(Request $request, array $params): Response
    {
        $payment = $this->payments->find((string) ($params['id'] ?? ''));
        if ($payment === null) {
            $this->flash->error('Paiement introuvable.');

            return Response::redirect(url('/comptabilite'));
        }

        if (($payment['status'] ?? '') !== PaymentRepository::STATUS_ACCEPTED) {
            $this->flash->error('Seul un paiement accepté peut être rapproché.');

            return Response::redirect(url('/comptabilite'));
        }

        $this->payments->update((string) $payment['id'], static fn (array $row): array => ['reconciled' => true] + $row);
        $this->flash->success(sprintf('Paiement %s rapproché.', $payment['id']));

        return Response::redirect(url('/comptabilite'));
    }

    /** @param array<string, string> $params */
    public function export(Request $request, array $params): Response
    {
        $lines = ['reference;date;client;montant_ttc;statut;carte;derniers_chiffres;rapproche'];

        foreach ($this->payments->all() as $payment) {
            $lines[] = implode(';', [
                (string) $payment['order_ref'],
                (string) $payment['created_at'],
                (string) $payment['customer_email'],
                number_format(((int) $payment['amount_cents']) / 100, 2, ',', ''),
                (string) $payment['status'],
                (string) $payment['card_brand'],
                (string) $payment['card_last4'],
                ($payment['reconciled'] ?? false) ? 'oui' : 'non',
            ]);
        }

        return new Response(200, implode(PHP_EOL, $lines) . PHP_EOL, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="paiements-testme.csv"',
        ]);
    }
}
