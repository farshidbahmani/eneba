<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** F-CART acceptance subset: guest cart, stock validation, merge. */
final class CartTest extends WebTestCase
{
    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $encryption = TestEncryption::digitalKeyEncryption($kernel);
        CommerceTestInventory::insertOfferKeys($em, $encryption, CommerceTestInventory::fixtureDemoOfferId(), 3);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testGuestAddAndSubtotal(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 2], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $cart = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $cart['lines']);
        self::assertSame(2, $cart['lines'][0]['quantity']);
        self::assertGreaterThan(0, $cart['subtotalCents']);
    }

    public function testMergeOnRegister(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'cart-merge+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $client->request('GET', '/api/v1/cart');
        self::assertResponseIsSuccessful();
        $cart = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $cart['lines']);
    }

    public function testRemoveLine(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'DELETE',
            '/api/v1/cart/lines/'.$offerId,
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();
        $cart = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(0, $cart['lines']);
    }

    public function testQuantityAboveStockRejected(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 5], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}