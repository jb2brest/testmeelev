<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\OrderRepository;
use TestMe\Repository\ProductRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Analytics;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

final class HomeController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly ProductRepository $products,
        private readonly OrderRepository $orders,
        private readonly Analytics $analytics,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function index(Request $request, array $params): Response
    {
        $catalogue = $this->products->catalogue();
        $user = $this->auth->user();

        return $this->page($request, 'accueil', [
            'title' => 'Test Me — portail d’achat en ligne',
            'produits' => array_slice($catalogue, 0, 6),
            'categories' => $this->products->categories(),
            'totalProduits' => count($catalogue),
            'analytics' => $this->analytics,
            'commandesRecentes' => $user === null ? [] : $this->orders->ofUser((string) $user['id']),
        ]);
    }
}
