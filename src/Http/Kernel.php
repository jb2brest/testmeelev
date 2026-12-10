<?php

declare(strict_types=1);

namespace TestMe\Http;

use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

/**
 * Cœur de l'application : transforme une requête HTTP en réponse.
 *
 * Ordre de traitement : route → jeton CSRF → authentification → rôle → action.
 */
final class Kernel
{
    public function __construct(
        private readonly Router $router,
        private readonly Auth $auth,
        private readonly Csrf $csrf,
        private readonly Flash $flash,
        private readonly PageRenderer $renderer,
    ) {
    }

    public function handle(Request $request): Response
    {
        try {
            $match = $this->router->match($request->method, $request->path);

            if ($match === null) {
                if ($this->router->methodsFor($request->path) !== []) {
                    return $this->renderer->renderError(
                        $request,
                        405,
                        'Méthode non autorisée',
                        'Cette adresse n’accepte pas la méthode HTTP utilisée.',
                    );
                }

                return $this->renderer->renderError(
                    $request,
                    404,
                    'Page introuvable',
                    'La page demandée n’existe pas. Vérifiez l’adresse saisie.',
                );
            }

            if ($request->isPost() && !$this->csrf->isValid($request)) {
                return $this->renderer->renderError(
                    $request,
                    419,
                    'Formulaire expiré',
                    'Le jeton de sécurité est absent ou invalide. Rechargez la page puis recommencez.',
                );
            }

            $roles = $match['roles'];
            if ($roles !== null) {
                if (!$this->auth->isAuthenticated()) {
                    $this->flash->info('Connectez-vous pour accéder à cette page.');

                    return Response::redirect(url('/connexion?suite=' . rawurlencode($request->path)));
                }

                if ($roles !== [] && !$this->auth->hasRole(...$roles)) {
                    return $this->renderer->renderError(
                        $request,
                        403,
                        'Accès refusé',
                        'Votre compte ne dispose pas des droits nécessaires pour consulter cette page.',
                    );
                }
            }

            return ($match['handler'])($request, $match['params']);
        } catch (\Throwable $exception) {
            error_log(sprintf(
                '[Test Me] %s : %s (%s:%d)',
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
            ));

            return $this->renderer->renderError(
                $request,
                500,
                'Erreur interne',
                'Une erreur inattendue est survenue. L’incident a été enregistré.',
            );
        }
    }
}
