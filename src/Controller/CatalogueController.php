<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Repository\ProductRepository;
use TestMe\Security\Csrf;
use TestMe\Service\Analytics;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

final class CatalogueController extends Controller
{
    public function __construct(
        PageRenderer $renderer,
        Auth $auth,
        Flash $flash,
        Csrf $csrf,
        private readonly ProductRepository $products,
        private readonly Analytics $analytics,
    ) {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /**
     * Liste publique des produits, accessible sans authentification.
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params): Response
    {
        $query = $request->queryString('q');
        $category = $request->queryString('categorie');
        $sort = $request->queryString('tri', 'nom');

        return $this->page($request, 'produits/index', [
            'title' => 'Catalogue — Test Me',
            'produits' => $this->products->search($query, $category, $sort),
            'categories' => $this->products->categories(),
            'q' => $query,
            'categorie' => $category,
            'tri' => $sort,
            'analytics' => $this->analytics,
        ]);
    }

    /** @param array<string, string> $params */
    public function show(Request $request, array $params): Response
    {
        $product = $this->products->find($params['id']);

        if ($product === null || !($product['active'] ?? true)) {
            return $this->notFound($request, 'Ce produit n’existe pas ou n’est plus commercialisé.');
        }

        return $this->page($request, 'produits/show', [
            'title' => $product['name'] . ' — Test Me',
            'produit' => $product,
            'analytics' => $this->analytics,
            'similaires' => array_slice(array_values(array_filter(
                $this->products->search('', (string) $product['category']),
                static fn (array $other): bool => $other['id'] !== $product['id'],
            )), 0, 3),
        ]);
    }
}
