<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Services\Payments\Drivers\BankTransferGateway;
use App\Services\Payments\Drivers\CodGateway;
use App\Services\Payments\Drivers\MomoGateway;
use App\Services\Payments\Drivers\StripeGateway;
use App\Services\Payments\Drivers\VnpayGateway;
use Illuminate\Contracts\Container\Container;

/** Resolves the gateway driver for a payment method and knows which methods are usable right now. */
class PaymentManager
{
    /** @var array<string, class-string<PaymentGateway>> */
    private const DRIVERS = [
        'cod' => CodGateway::class,
        'bank_transfer' => BankTransferGateway::class,
        'vnpay' => VnpayGateway::class,
        'momo' => MomoGateway::class,
        'stripe' => StripeGateway::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function gateway(PaymentMethod $method): PaymentGateway
    {
        return $this->container->make(self::DRIVERS[$method->value]);
    }

    /**
     * Methods offered at checkout: COD plus every gateway whose credentials are present.
     *
     * @return list<PaymentMethod>
     */
    public function available(): array
    {
        return array_values(array_filter(
            PaymentMethod::cases(),
            fn (PaymentMethod $method) => $this->gateway($method)->isConfigured(),
        ));
    }

    public function isAvailable(PaymentMethod $method): bool
    {
        return $this->gateway($method)->isConfigured();
    }
}
