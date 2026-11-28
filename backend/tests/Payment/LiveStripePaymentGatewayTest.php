<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Payment\Application\LiveStripePaymentGateway;
use PHPUnit\Framework\TestCase;

final class LiveStripePaymentGatewayTest extends TestCase
{
    public function testRejectsLiveSecretKeyOutsideProduction(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('sk_test_');

        new LiveStripePaymentGateway('sk_live_01234567890123456789012', 'dev');
    }

    public function testAcceptsTestSecretKeyInDev(): void
    {
        $gateway = new LiveStripePaymentGateway('sk_test_01234567890123456789012', 'dev');

        self::assertInstanceOf(LiveStripePaymentGateway::class, $gateway);
    }
}