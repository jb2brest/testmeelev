<?php

declare(strict_types=1);

namespace TestMe\Repository;

final class UserRepository extends Repository
{
    protected function collection(): string
    {
        return 'users';
    }

    protected function idPrefix(): string
    {
        return 'usr';
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $normalized = mb_strtolower(trim($email));
        foreach ($this->all() as $user) {
            if (mb_strtolower((string) $user['email']) === $normalized) {
                return $user;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function byRole(string $role): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $user): bool => ($user['role'] ?? '') === $role,
        ));
    }

    /**
     * @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    public function createUser(array $attributes): array
    {
        return $this->create([
            'name' => $attributes['name'],
            'email' => mb_strtolower($attributes['email']),
            'password_hash' => $attributes['password_hash'],
            'role' => $attributes['role'] ?? 'client',
            'created_at' => $attributes['created_at'] ?? gmdate('c'),
        ]);
    }
}
