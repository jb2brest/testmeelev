<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

abstract class Controller
{
    public function __construct(
        protected readonly PageRenderer $renderer,
        protected readonly Auth $auth,
        protected readonly Flash $flash,
        protected readonly Csrf $csrf,
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function page(Request $request, string $template, array $data = [], int $status = 200): Response
    {
        return $this->renderer->render($request, $template, $data, $status);
    }

    protected function notFound(Request $request, string $message = 'La page demandée n’existe pas.'): Response
    {
        return $this->renderer->renderError($request, 404, 'Élément introuvable', $message);
    }
}
