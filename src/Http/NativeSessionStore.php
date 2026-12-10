<?php

declare(strict_types=1);

namespace TestMe\Http;

/**
 * Session PHP native ($_SESSION).
 */
final class NativeSessionStore implements SessionStore
{
    /** @param array<string, mixed> $data */
    public function __construct(private array &$data)
    {
    }

    public static function start(): self
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $secure = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? 'off') !== 'off';
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => $secure,
                'path' => '/',
            ]);
            session_start();
        }

        /** @var array<string, mixed> $data */
        $data = &$_SESSION;

        return new self($data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function clear(): void
    {
        $this->data = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
