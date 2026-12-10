<?php

declare(strict_types=1);

namespace TestMe\Http;

/**
 * Routeur minimaliste : motifs "/produit/{id}", méthodes HTTP, rôles requis.
 */
final class Router
{
    /** @var list<array{method: string, pattern: string, regex: string, handler: callable, roles: ?list<string>}> */
    private array $routes = [];

    /**
     * @param callable(Request, array<string, string>): Response $handler
     * @param list<string>|null $roles rôles autorisés (null = public, [] = simple authentification)
     */
    public function add(string $method, string $pattern, callable $handler, ?array $roles = null): void
    {
        $regex = preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', $pattern);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $pattern,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'roles' => $roles,
        ];
    }

    /** @param callable(Request, array<string, string>): Response $handler */
    public function get(string $pattern, callable $handler, ?array $roles = null): void
    {
        $this->add('GET', $pattern, $handler, $roles);
    }

    /** @param callable(Request, array<string, string>): Response $handler */
    public function post(string $pattern, callable $handler, ?array $roles = null): void
    {
        $this->add('POST', $pattern, $handler, $roles);
    }

    /**
     * @return array{handler: callable, params: array<string, string>, roles: ?list<string>}|null
     */
    public function match(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method) || !preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            $params = [];
            foreach ($matches as $name => $value) {
                if (is_string($name)) {
                    $params[$name] = $value;
                }
            }

            return ['handler' => $route['handler'], 'params' => $params, 'roles' => $route['roles']];
        }

        return null;
    }

    /** @return list<string> */
    public function methodsFor(string $path): array
    {
        $methods = [];
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path)) {
                $methods[] = $route['method'];
            }
        }

        return array_values(array_unique($methods));
    }
}
