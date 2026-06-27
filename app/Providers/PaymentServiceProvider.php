<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Infrastructure\Payment\PaymentGatewayFactory;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // 1. Register PaymentGatewayFactory as a singleton
        $this->app->singleton(PaymentGatewayFactory::class, function ($app) {
            return new PaymentGatewayFactory();
        });

        // 2. Bind PaymentGatewayInterface to resolve the default configured gateway dynamically
        $this->app->bind(PaymentGatewayInterface::class, function ($app) {
            $factory = $app->make(PaymentGatewayFactory::class);
            $defaultGateway = config('payment.default', 'stripe');
            return $factory->resolve($defaultGateway);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
