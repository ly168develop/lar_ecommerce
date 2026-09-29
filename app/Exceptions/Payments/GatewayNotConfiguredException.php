<?php

declare(strict_types=1);

namespace App\Exceptions\Payments;

class GatewayNotConfiguredException extends GatewayException
{
    public function __construct(string $gateway)
    {
        parent::__construct("Cổng thanh toán {$gateway} chưa được cấu hình.");
    }
}
