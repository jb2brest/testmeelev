<?php

declare(strict_types=1);

namespace TestMe\Storage;

/**
 * Base de données "fichier JSON".
 *
 * Toutes les collections (utilisateurs, produits, commandes, paiements) vivent
 * dans un seul fichier JSON. Les écritures passent par transaction() qui prend
 * un verrou exclusif : c'est ce qui rend l'application utilisable en TP par
 * plusieurs navigateurs en même temps.
 */
final class JsonDatabase
{
    /**
     * Nombre de lectures du fichier depuis la dernière remise à zéro.
     * Utilisé par les tests de performance pour détecter les accès répétés.
     */
    private static int $readCount = 0;

    public function __construct(private readonly string $path)
    {
    }

    public static function resetReadCounter(): void
    {
        self::$readCount = 0;
    }

    public static function readCount(): int
    {
        return self::$readCount;
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * Lit tout le contenu de la base.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function read(): array
    {
        self::$readCount++;

        if (!file_exists($this->path)) {
            throw new \RuntimeException(sprintf('Base de données absente : %s', $this->path));
        }
        if (!is_readable($this->path)) {
            throw new \RuntimeException(sprintf('Base de données illisible : %s', $this->path));
        }

        $raw = file_get_contents($this->path);
        if ($raw === false || trim($raw) === '') {
            throw new \RuntimeException('Base de données vide ou illisible.');
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Base de données JSON invalide : ' . json_last_error_msg());
        }

        return $data;
    }

    /**
     * Exécute une mutation sous verrou exclusif puis réécrit le fichier
     * de manière atomique (écriture dans un fichier temporaire + rename).
     *
     * @template T
     * @param callable(array<string, mixed>): array{0: array<string, mixed>, 1: T} $mutation
     * @return T
     */
    public function transaction(callable $mutation): mixed
    {
        $lock = fopen($this->path . '.lock', 'c');
        if ($lock === false) {
            throw new \RuntimeException('Impossible d’ouvrir le verrou de la base.');
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                throw new \RuntimeException('Impossible de verrouiller la base.');
            }

            $data = $this->read();
            [$updated, $result] = $mutation($data);
            $this->persist($updated);

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * Remplace le contenu de la base (utilisé par le script de réinitialisation).
     *
     * @param array<string, mixed> $data
     */
    public function replace(array $data): void
    {
        $this->persist($data);
    }

    /** @param array<string, mixed> $data */
    private function persist(array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new \RuntimeException('Sérialisation JSON impossible : ' . json_last_error_msg());
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) && !mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf('Impossible de créer le dossier %s', $directory));
        }

        $temporary = tempnam($directory, 'db');
        if ($temporary === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire.');
        }

        try {
            if (file_put_contents($temporary, $json . PHP_EOL) === false) {
                throw new \RuntimeException('Écriture de la base impossible.');
            }
            if (!rename($temporary, $this->path)) {
                throw new \RuntimeException('Remplacement atomique de la base impossible.');
            }
        } finally {
            if (file_exists($temporary)) {
                @unlink($temporary);
            }
        }
    }
}
