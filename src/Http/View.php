<?php

declare(strict_types=1);

namespace TestMe\Http;

/**
 * Moteur de gabarits : fichiers PHP de views/ rendus dans un layout commun.
 */
final class View
{
    public function __construct(private readonly string $viewsPath)
    {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data): string
    {
        $content = $this->capture($template, $data);

        return $this->capture('layout', ['content' => $content] + $data);
    }

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        $file = $this->viewsPath . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException(sprintf('Gabarit introuvable : %s', $template));
        }

        extract($data, EXTR_SKIP);

        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();

            throw $e;
        }

        return (string) ob_get_clean();
    }
}
