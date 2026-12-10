<?php

declare(strict_types=1);

namespace TestMe\Domain;

interface ProductCatalog
{
    /** @return array<string, mixed>|null */
    public function find(string $id): ?array;
}
