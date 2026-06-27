<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Payment Gateway
    |--------------------------------------------------------------------------
    |
    | This option controls the default payment gateway connection that will be
    | utilized by the application when processing payments.
    |
    */

    'default' => env('PAYMENT_GATEWAY_DEFAULT', 'stripe'),

    /*
    |--------------------------------------------------------------------------
    | Enabled Payment Gateways
    |--------------------------------------------------------------------------
    |
    | This option controls which gateways are active. Attempting to charge
    | through a gateway not listed here will fail validation checks.
    |
    */

    'enabled' => explode(',', env('PAYMENT_GATEWAYS_ENABLED', 'stripe,paypal,mock')),

    /*
    |--------------------------------------------------------------------------
    | Payment Gateways Credentials & Classes
    |--------------------------------------------------------------------------
    |
    | Here you may configure all gateway drivers and credentials.
    | Adding a new gateway requires mapping the driver class and environment keys.
    |
    */

    'gateways' => [
        'stripe' => [
            'driver'         => \App\Infrastructure\Payment\Gateways\StripeGateway::class,
            'key'            => env('STRIPE_KEY'),
            'secret'         => env('STRIPE_SECRET'),
            'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        ],
        'paypal' => [
            'driver'        => \App\Infrastructure\Payment\Gateways\PayPalGateway::class,
            'client_id'     => env('PAYPAL_CLIENT_ID'),
            'client_secret' => env('PAYPAL_CLIENT_SECRET'),
            'mode'          => env('PAYPAL_MODE', 'sandbox'),
        ],
        'mock' => [
            'driver'        => \App\Infrastructure\Payment\Gateways\MockGateway::class,
        ],
    ],

];
