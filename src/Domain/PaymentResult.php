<?php

declare(strict_types=1);

namespace TestMe\Domain;

final class PaymentResult
{
    public function __construct(
        public readonly bool $accepted,
        public readonly string $code,
        public readonly string $message,
        public readonly string $last4,
        public readonly string $brand,
    ) {
    }

    public function failureReason(): ?string
    {
        return $this->accepted ? null : $this->message;
    }
}
