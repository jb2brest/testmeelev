<?php

declare(strict_types=1);

namespace TestMe\Http;

use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

/**
 * Assemble les données communes à toutes les pages (utilisateur connecté,
 * messages, jeton CSRF, URL courante) puis rend le gabarit.
 */
final class PageRenderer
{
    public function __construct(
        private readonly View $view,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly Flash $flash,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(Request $request, string $template, array $data = [], int $status = 200): Response
    {
        $globals = [
            'user' => $this->auth->user(),
            'flash' => $this->flash->consume(),
            'csrfField' => $this->csrf->field(),
            'path' => $request->path,
            'title' => $data['title'] ?? 'Test Me',
        ];

        try {
            $html = $this->view->render($template, $data + $globals);
        } catch (\Throwable $exception) {
            error_log('[Test Me] Rendu impossible : ' . $exception->getMessage());
            $html = '<h1>Erreur interne</h1><p>La page demandée ne peut pas être affichée.</p>';

            return Response::html($html, 500);
        }

        return Response::html($html, $status);
    }

    /** @param array<string, mixed> $data */
    public function renderError(Request $request, int $status, string $title, string $message, array $data = []): Response
    {
        return $this->render(
            $request,
            'erreurs/page',
            $data + ['title' => $title, 'status' => $status, 'titre' => $title, 'message' => $message],
            $status,
        );
    }
}
