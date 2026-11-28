<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Payment\Application\LiveStripePaymentGateway;
use App\Payment\Application\ResolvingStripePaymentGateway;
use App\Payment\Application\StripeNotConfiguredException;
use App\Payment\Application\TestStripePaymentGateway;
use PHPUnit\Framework\TestCase;

final class ResolvingStripePaymentGatewayTest extends TestCase
{
    public function testThrowsWhenSecretMissingOutsidePhpunit(): void
    {
        $resolver = new ResolvingStripePaymentGateway(
            new LiveStripePaymentGateway('sk_test_unit_fake', 'test'),
            new TestStripePaymentGateway('http://localhost:5173'),
            '',
        );

        $this->expectException(StripeNotConfiguredException::class);

        $resolver->createOrRetrieveCheckoutSession(
            '',
            'eur',
            [['name' => 'Test Game', 'unitAmountCents' => 100, 'quantity' => 1]],
            ['orderId' => '11111111-1111-4111-8111-111111111111'],
            'http://localhost:5173/checkout/success',
            'http://localhost:5173/checkout/cancel',
        );
    }
}