<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    /**
     * Resolve a payment gateway instance by its name identifier.
     */
    public function resolve(string $gateway): PaymentGatewayInterface
    {
        $config = config("payment.gateways.{$gateway}");

        if (! $config || ! in_array($gateway, config('payment.enabled', []), true)) {
            throw new \App\Domain\Payment\Exceptions\GatewayNotSupportedException($gateway);
        }

        $driverClass = $config['driver'];

        if (! class_exists($driverClass)) {
            throw new \App\Domain\Payment\Exceptions\GatewayNotSupportedException($gateway);
        }

        // Instantiates via the service container to resolve any DI
        return app($driverClass);
    }
}
