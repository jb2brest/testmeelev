<?php

declare(strict_types=1);

namespace TestMe\Security;

use TestMe\Http\Request;
use TestMe\Http\SessionStore;

/**
 * Protection CSRF : un jeton par session, exigé sur toutes les requêtes POST.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public function __construct(private readonly SessionStore $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function field(): string
    {
        return sprintf('<input type="hidden" name="_token" value="%s">', htmlspecialchars($this->token(), ENT_QUOTES));
    }

    public function isValid(Request $request): bool
    {
        $submitted = $request->input('_token');
        if (!is_string($submitted)) {
            $submitted = $request->server['HTTP_X_CSRF_TOKEN'] ?? '';
        }

        $expected = $this->session->get(self::SESSION_KEY);

        return is_string($expected) && is_string($submitted) && $submitted !== ''
            && hash_equals($expected, $submitted);
    }
}
