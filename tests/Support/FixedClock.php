<?php

declare(strict_types=1);

namespace TestMe\Tests\Support;

use TestMe\Support\Clock;

/**
 * Horloge figée : les tests ne dépendent ni de la date du jour ni du fuseau.
 */
final class FixedClock implements Clock
{
    public function __construct(private readonly \DateTimeImmutable $now)
    {
    }

    public static function default(): self
    {
        return new self(new \DateTimeImmutable('2026-03-15T10:00:00+00:00'));
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
