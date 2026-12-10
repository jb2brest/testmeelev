<?php

declare(strict_types=1);

namespace TestMe\Controller;

use TestMe\Http\PageRenderer;
use TestMe\Http\Request;
use TestMe\Http\Response;
use TestMe\Security\Csrf;
use TestMe\Service\Auth;
use TestMe\Service\Flash;

final class AuthController extends Controller
{
    public function __construct(PageRenderer $renderer, Auth $auth, Flash $flash, Csrf $csrf)
    {
        parent::__construct($renderer, $auth, $flash, $csrf);
    }

    /** @param array<string, string> $params */
    public function loginForm(Request $request, array $params): Response
    {
        if ($this->auth->isAuthenticated()) {
            return Response::redirect(url($this->homeFor($this->auth->role())));
        }

        return $this->page($request, 'auth/connexion', [
            'title' => 'Connexion — Test Me',
            'email' => $request->queryString('email'),
            'suite' => $request->queryString('suite'),
            'erreur' => null,
        ]);
    }

    /** @param array<string, string> $params */
    public function login(Request $request, array $params): Response
    {
        $email = $request->inputString('email');
        $password = $request->inputString('password');
        $suite = $request->inputString('suite');

        $result = $this->auth->attempt($email, $password);

        if (!$result['ok'] || $result['user'] === null) {
            return $this->page($request, 'auth/connexion', [
                'title' => 'Connexion — Test Me',
                'email' => $email,
                'suite' => $suite,
                'erreur' => $result['message'],
            ], 401);
        }

        $this->auth->login($result['user']);
        $this->flash->success(sprintf('Bienvenue %s !', $result['user']['name']));

        $destination = $suite !== '' && str_starts_with($suite, '/') ? $suite : $this->homeFor((string) $result['user']['role']);

        return Response::redirect(url($destination));
    }

    /** @param array<string, string> $params */
    public function registerForm(Request $request, array $params): Response
    {
        return $this->page($request, 'auth/inscription', [
            'title' => 'Créer un compte — Test Me',
            'name' => '',
            'email' => '',
            'erreurs' => [],
        ]);
    }

    /** @param array<string, string> $params */
    public function register(Request $request, array $params): Response
    {
        $name = $request->inputString('name');
        $email = $request->inputString('email');
        $password = $request->inputString('password');
        $confirmation = $request->inputString('password_confirmation');

        $result = $this->auth->register($name, $email, $password, $confirmation);

        if (!$result['ok'] || $result['user'] === null) {
            return $this->page($request, 'auth/inscription', [
                'title' => 'Créer un compte — Test Me',
                'name' => $name,
                'email' => $email,
                'erreurs' => [$result['message']],
            ], 422);
        }

        $this->auth->login($result['user']);
        $this->flash->success('Votre compte client a été créé. Bonne visite !');

        return Response::redirect(url('/produits'));
    }

    /** @param array<string, string> $params */
    public function logout(Request $request, array $params): Response
    {
        $this->auth->logout();
        $this->flash->info('Vous êtes déconnecté.');

        return Response::redirect(url('/'));
    }

    private function homeFor(?string $role): string
    {
        return match ($role) {
            'admin' => '/admin',
            'comptable' => '/comptabilite',
            'expediteur' => '/expedition',
            default => '/',
        };
    }
}
