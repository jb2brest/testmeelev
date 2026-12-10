<?php

declare(strict_types=1);

namespace TestMe\Repository;

use TestMe\Storage\JsonDatabase;

/**
 * Accès générique à une collection du fichier JSON.
 */
abstract class Repository
{
    public function __construct(protected readonly JsonDatabase $db)
    {
    }

    /** Nom de la collection dans data/db.json. */
    abstract protected function collection(): string;

    /** Préfixe des identifiants générés (ex. "prd"). */
    abstract protected function idPrefix(): string;

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->db->read()[$this->collection()] ?? [];

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function find(string $id): ?array
    {
        foreach ($this->all() as $row) {
            if (($row['id'] ?? null) === $id) {
                return $row;
            }
        }

        return null;
    }

    public function count(): int
    {
        return count($this->all());
    }

    /** @param array<string, mixed> $row */
    public function create(array $row): array
    {
        return $this->db->transaction(function (array $data) use ($row): array {
            $row['id'] ??= $this->newId();
            $data[$this->collection()][] = $row;

            return [$data, $row];
        });
    }

    /**
     * Met à jour l'enregistrement ; le callback reçoit la ligne et renvoie la ligne modifiée.
     *
     * @param callable(array<string, mixed>): array<string, mixed> $mutator
     * @return array<string, mixed>|null
     */
    public function update(string $id, callable $mutator): ?array
    {
        return $this->db->transaction(function (array $data) use ($id, $mutator): array {
            foreach ($data[$this->collection()] ?? [] as $index => $row) {
                if (($row['id'] ?? null) !== $id) {
                    continue;
                }

                $updated = $mutator($row);
                $data[$this->collection()][$index] = $updated;

                return [$data, $updated];
            }

            return [$data, null];
        });
    }

    public function delete(string $id): bool
    {
        return $this->db->transaction(function (array $data) use ($id): array {
            $before = count($data[$this->collection()] ?? []);
            $rows = array_values(array_filter(
                $data[$this->collection()] ?? [],
                static fn (array $row): bool => ($row['id'] ?? null) !== $id,
            ));
            $data[$this->collection()] = $rows;

            return [$data, count($rows) < $before];
        });
    }

    /**
     * Mutation complète de la base (transactions multi-collections).
     *
     * @template T
     * @param callable(array<string, mixed>): array{0: array<string, mixed>, 1: T} $mutation
     * @return T
     */
    protected function mutate(callable $mutation): mixed
    {
        return $this->db->transaction($mutation);
    }

    protected function newId(): string
    {
        return sprintf('%s_%s', $this->idPrefix(), bin2hex(random_bytes(6)));
    }
}
