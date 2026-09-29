<?php

declare(strict_types=1);

namespace App\Services\Payments;

/** Outcome of starting a payment: redirect the customer, show instructions, or nothing more to do. */
final class PaymentResult
{
    /**
     * @param  array<string, string>|null  $instructions  label => value, shown on the order page
     */
    public function __construct(
        public readonly ?string $redirectUrl = null,
        public readonly ?array $instructions = null,
        public readonly ?string $providerRef = null,
    ) {}

    public static function redirect(string $url, ?string $providerRef = null): self
    {
        return new self(redirectUrl: $url, providerRef: $providerRef);
    }

    /** @param  array<string, string>  $instructions */
    public static function instructions(array $instructions): self
    {
        return new self(instructions: $instructions);
    }

    public static function none(): self
    {
        return new self;
    }
}
