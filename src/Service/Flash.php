<?php

declare(strict_types=1);

namespace TestMe\Service;

use TestMe\Http\SessionStore;

/**
 * Messages éphémères affichés une seule fois après une redirection.
 */
final class Flash
{
    private const KEY = 'flash';

    public function __construct(private readonly SessionStore $session)
    {
    }

    public function success(string $message): void
    {
        $this->add('succes', $message);
    }

    public function error(string $message): void
    {
        $this->add('erreur', $message);
    }

    public function info(string $message): void
    {
        $this->add('info', $message);
    }

    public function add(string $type, string $message): void
    {
        $messages = $this->session->get(self::KEY, []);
        if (!is_array($messages)) {
            $messages = [];
        }
        $messages[] = ['type' => $type, 'message' => $message];
        $this->session->set(self::KEY, $messages);
    }

    /** @return list<array{type: string, message: string}> */
    public function consume(): array
    {
        $messages = $this->session->get(self::KEY, []);
        $this->session->remove(self::KEY);

        return is_array($messages) ? array_values($messages) : [];
    }
}
