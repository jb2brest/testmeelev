<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\OrderRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;
use TestMe\Support\Clock;

/**
 * Espace expéditeur : préparation et suivi des colis.
 */
final class ShippingController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly OrderRepository $orders,
        private readonly Clock $clock,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params): Response
    {
        return $this->page($request, 'expedition/index', [
            'title' => 'Expéditions — Test Me',
            'aPreparer' => $this->orders->withStatuses(OrderRepository::STATUS_PAID),
            'enCours' => $this->orders->withStatuses(OrderRepository::STATUS_PREPARING),
            'expediees' => $this->orders->withStatuses(OrderRepository::STATUS_SHIPPED),
            'livrees' => array_slice($this->orders->withStatuses(OrderRepository::STATUS_DELIVERED), 0, 10),
        ]);
    }

    /** @param array<string, string> $params */
    public function ship(Request $request, array $params): Response
    {
        $order = $this->orders->findByRef((string) ($params['ref'] ?? ''));
        if ($order === null) {
            $this->flash->error('Commande introuvable.');

            return Response::redirect(url('/expedition'));
        }

        if (!in_array($order['status'], [OrderRepository::STATUS_PAID, OrderRepository::STATUS_PREPARING], true)) {
            $this->flash->error('Cette commande n’est pas prête à être expédiée.');

            return Response::redirect(url('/expedition'));
        }

        $tracking = $request->inputString('tracking');
        if ($tracking === '') {
            $tracking = 'TM' . $this->clock->now()->format('ymd') . strtoupper(bin2hex(random_bytes(3)));
        }

        $this->orders->update((string) $order['id'], static fn (array $row): array => [
            'status' => OrderRepository::STATUS_SHIPPED,
            'tracking_number' => $tracking,
        ] + $row);

        $this->flash->success(sprintf('Commande %s expédiée (suivi %s).', $order['ref'], $tracking));

        return Response::redirect(url('/expedition'));
    }

    /** @param array<string, string> $params */
    public function deliver(Request $request, array $params): Response
    {
        $order = $this->orders->findByRef((string) ($params['ref'] ?? ''));
        if ($order === null) {
            $this->flash->error('Commande introuvable.');

            return Response::redirect(url('/expedition'));
        }

        if ($order['status'] !== OrderRepository::STATUS_SHIPPED) {
            $this->flash->error('Seule une commande expédiée peut être marquée comme livrée.');

            return Response::redirect(url('/expedition'));
        }

        $this->orders->update((string) $order['id'], static fn (array $row): array => [
            'status' => OrderRepository::STATUS_DELIVERED,
        ] + $row);

        $this->flash->success(sprintf('Commande %s marquée comme livrée.', $order['ref']));

        return Response::redirect(url('/expedition'));
    }
}
