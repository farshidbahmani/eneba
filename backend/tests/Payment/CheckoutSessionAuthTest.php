<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Tests\Support\DatabasePreparer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CheckoutSessionAuthTest extends WebTestCase
{
    public function testGuestCannotCreateCheckoutSession(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(static::$kernel, force: true);
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('GET', '/api/v1/csrf-token');
        $csrf = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR)['csrfToken'];

        $client->request(
            'POST',
            '/api/v1/orders/00000000-0000-4000-8000-000000000099/checkout-sessions',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );

        self::assertResponseStatusCodeSame(401);
    }
}