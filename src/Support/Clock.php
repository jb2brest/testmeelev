<?php

declare(strict_types=1);

namespace TestMe\Support;

/**
 * Source de temps injectable : les tests peuvent figer l'horloge.
 */
interface Clock
{
    public function now(): \DateTimeImmutable;
}
