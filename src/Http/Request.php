<?php

declare(strict_types=1);

namespace TestMe\Http;

use TestMe\Support\Url;

final class Request
{
    /**
     * @param array<string, mixed>  $query
     * @param array<string, mixed>  $post
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $server
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $post = [],
        public readonly array $cookies = [],
        public readonly array $server = [],
        public readonly string $body = '',
        public readonly string $basePath = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $basePath = self::detectBasePath();
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::stripBasePath(self::normalizePath($path), $basePath),
            $_GET,
            $_POST,
            array_map('strval', $_COOKIE),
            $_SERVER,
            (string) file_get_contents('php://input'),
            $basePath,
        );
    }

    /**
     * Chemin d'installation : "" à la racine du domaine, "/testme/public" lorsque
     * l'application est publiée dans un sous-dossier.
     *
     * La variable d'environnement TESTME_BASE force la valeur (utile derrière un
     * mandataire ou un alias Apache).
     */
    public static function detectBasePath(): string
    {
        $impose = getenv('TESTME_BASE');
        if (is_string($impose)) {
            return rtrim($impose, '/');
        }

        return Url::detectFromScriptName($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    }

    /**
     * Retire le chemin d'installation de l'URL demandée pour ne garder que la
     * route : "/testme/public/produits" devient "/produits".
     */
    public static function stripBasePath(string $path, string $basePath): string
    {
        if ($basePath === '' || !str_starts_with($path, $basePath)) {
            return $path;
        }

        $reste = substr($path, strlen($basePath));

        return self::normalizePath($reste === '' ? '/' : $reste);
    }

    public static function normalizePath(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $path = preg_replace('#/+#', '/', $path) ?? $path;

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function inputString(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function queryString(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_scalar($value) ? trim((string) $value) : $default;
    }

    public function withPath(string $path): self
    {
        return new self(
            $this->method,
            self::normalizePath($path),
            $this->query,
            $this->post,
            $this->cookies,
            $this->server,
            $this->body,
            $this->basePath,
        );
    }
}
