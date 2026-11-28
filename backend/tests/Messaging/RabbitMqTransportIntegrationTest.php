<?php

declare(strict_types=1);

namespace App\Tests\Messaging;

use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Requires Docker RabbitMQ on 127.0.0.1:5672 and PHP ext-amqp.
 */
#[Group('rabbitmq')]
final class RabbitMqTransportIntegrationTest extends KernelTestCase
{
    public function testDebugMessengerListsConfiguredTransports(): void
    {
        if (!\extension_loaded('amqp')) {
            self::markTestSkipped('ext-amqp is not installed.');
        }

        self::bootKernel(['environment' => 'dev']);
        $application = new Application(self::$kernel);
        $command = $application->find('debug:messenger');
        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertStringContainsString('webhooks', $tester->getDisplay());
        self::assertStringContainsString('failed', $tester->getDisplay());
    }
}