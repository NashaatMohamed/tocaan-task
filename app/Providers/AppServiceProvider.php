<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Domain\Order\Contracts\OrderRepositoryInterface::class,
            \App\Infrastructure\Repositories\EloquentOrderRepository::class
        );

        $this->app->bind(
            \App\Domain\Payment\Contracts\PaymentRepositoryInterface::class,
            \App\Infrastructure\Repositories\EloquentPaymentRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::policy(
            \App\Domain\Order\Models\Order::class,
            \App\Http\Policies\OrderPolicy::class
        );

        \Illuminate\Support\Facades\Gate::policy(
            \App\Domain\Payment\Models\Payment::class,
            \App\Http\Policies\PaymentPolicy::class
        );
    }
}
