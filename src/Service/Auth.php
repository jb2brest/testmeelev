<?php

declare(strict_types=1);

namespace TestMe\Service;

use TestMe\Http\SessionStore;
use TestMe\Repository\UserRepository;
use TestMe\Support\Clock;

/**
 * Authentification et contrôle des rôles.
 */
final class Auth
{
    public const ROLES = ['client', 'admin', 'comptable', 'expediteur'];

    private const SESSION_KEY = 'user_id';

    public function __construct(
        private readonly UserRepository $users,
        private readonly SessionStore $session,
        private readonly Clock $clock,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        $id = $this->session->get(self::SESSION_KEY);
        if (!is_string($id) || $id === '') {
            return null;
        }

        return $this->users->find($id);
    }

    public function role(): ?string
    {
        return $this->user()['role'] ?? null;
    }

    public function isAuthenticated(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Vérifie si l'utilisateur connecté possède l'un des rôles demandés.
     */
    public function hasRole(string ...$roles): bool
    {
        $role = $this->role();

        return $role !== null && in_array($role, $roles, true);
    }

    /**
     * Contrôle les identifiants.
     *
     * @return array{ok: bool, message: string, user: array<string, mixed>|null}
     */
    public function attempt(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            return ['ok' => false, 'message' => 'Aucun compte ne correspond à cette adresse e-mail.', 'user' => null];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => 'Mot de passe incorrect.', 'user' => null];
        }

        return ['ok' => true, 'message' => 'Connexion réussie.', 'user' => $user];
    }

    /**
     * Ouvre la session.
     *
     * @param array<string, mixed> $user
     */
    public function login(array $user): void
    {
        $this->session->set(self::SESSION_KEY, (string) $user['id']);
    }

    public function logout(): void
    {
        $this->session->remove(self::SESSION_KEY);
        $this->session->regenerate();
    }

    /**
     * @return array{ok: bool, message: string, user: array<string, mixed>|null}
     */
    public function register(string $name, string $email, string $password, string $confirmation): array
    {
        $name = trim($name);
        $email = mb_strtolower(trim($email));

        if (mb_strlen($name) < 2) {
            return $this->failure('Le nom doit contenir au moins 2 caractères.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->failure('L’adresse e-mail est invalide.');
        }

        if ($this->users->findByEmail($email) !== null) {
            return $this->failure('Un compte existe déjà avec cette adresse e-mail.');
        }

        if (mb_strlen($password) < 8) {
            return $this->failure('Le mot de passe doit contenir au moins 8 caractères.');
        }

        if ($password !== $confirmation) {
            return $this->failure('Les deux mots de passe ne correspondent pas.');
        }

        $user = $this->users->createUser([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'client',
            'created_at' => $this->clock->now()->format('c'),
        ]);

        return ['ok' => true, 'message' => 'Compte créé.', 'user' => $user];
    }

    /** @return array{ok: bool, message: string, user: null} */
    private function failure(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'user' => null];
    }
}
