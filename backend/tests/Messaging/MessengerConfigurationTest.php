<?php

declare(strict_types=1);

namespace App\Tests\Messaging;

use App\Messaging\Message\ProcessStripeWebhookMessage;
use App\Messaging\Message\ScanExpiredReservationsMessage;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\TraceableMessageBus;

final class MessengerConfigurationTest extends KernelTestCase
{
    public function testWebhookHandlerIsRegistered(): void
    {
        self::bootKernel();
        self::assertTrue(self::getContainer()->has(\App\Messaging\Handler\ProcessStripeWebhookHandler::class));
    }

    public function testReservationScanMessageDispatches(): void
    {
        self::bootKernel();
        $bus = self::getContainer()->get('messenger.default_bus');
        \assert($bus instanceof MessageBusInterface);
        $bus->dispatch(new ScanExpiredReservationsMessage(10));
        self::assertTrue(true);
    }
}