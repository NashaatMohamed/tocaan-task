<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Payment;

use App\Domain\Payment\Exceptions\GatewayNotSupportedException;
use App\Infrastructure\Payment\Gateways\MockGateway;
use App\Infrastructure\Payment\Gateways\PayPalGateway;
use App\Infrastructure\Payment\Gateways\StripeGateway;
use App\Infrastructure\Payment\PaymentGatewayFactory;
use Tests\TestCase;

class PaymentGatewayFactoryTest extends TestCase
{
    private PaymentGatewayFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new PaymentGatewayFactory();
    }

    /**
     * Test successful resolution of Stripe.
     */
    public function test_factory_resolves_stripe_gateway(): void
    {
        $gateway = $this->factory->resolve('stripe');

        $this->assertInstanceOf(StripeGateway::class, $gateway);
        $this->assertEquals('stripe', $gateway->getGatewayName());
    }

    /**
     * Test successful resolution of PayPal.
     */
    public function test_factory_resolves_paypal_gateway(): void
    {
        $gateway = $this->factory->resolve('paypal');

        $this->assertInstanceOf(PayPalGateway::class, $gateway);
        $this->assertEquals('paypal', $gateway->getGatewayName());
    }

    /**
     * Test successful resolution of Mock.
     */
    public function test_factory_resolves_mock_gateway(): void
    {
        $gateway = $this->factory->resolve('mock');

        $this->assertInstanceOf(MockGateway::class, $gateway);
        $this->assertEquals('mock', $gateway->getGatewayName());
    }

    /**
     * Test resolution failure for unsupported gateway.
     */
    public function test_factory_throws_unsupported_exception_for_unknown_gateway(): void
    {
        $this->expectException(GatewayNotSupportedException::class);
        $this->expectExceptionMessage("The payment gateway 'applepay' is not supported or is currently disabled.");

        $this->factory->resolve('applepay');
    }
}
