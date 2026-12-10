<?php

declare(strict_types=1);

namespace TestMe\Http;

/**
 * Abstraction de session : la version "tableau" sert aux tests automatisés,
 * la version native $GLOBALS/$_SESSION sert au navigateur.
 */
interface SessionStore
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    public function regenerate(): void;

    public function clear(): void;
}
