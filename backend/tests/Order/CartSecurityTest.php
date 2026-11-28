<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CartSecurityTest extends WebTestCase
{
    public function testAddLineRequiresCsrf(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(403);
    }
}