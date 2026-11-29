<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PendingCheckoutTest extends WebTestCase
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

    public function testPendingOrderEndpointAndCancelUnblocksNewCheckout(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'pending+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request('POST', '/api/v1/checkout/reviews', server: ['HTTP_X_CSRF_TOKEN' => $csrf]);
        $review = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/checkout/reviews/'.$review['reviewId'].'/commit',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        $commit = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $client->request('GET', '/api/v1/checkout/pending-order');
        self::assertResponseStatusCodeSame(200);
        $pending = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($commit['orderId'], $pending['orderId']);
        self::assertTrue($pending['actions']['canContinuePayment']);
        self::assertTrue($pending['actions']['canCancel']);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();
        $cancelled = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('cancelled', $cancelled['status']);

        $csrf = $this->fetchCsrf($client);
        $client->request('POST', '/api/v1/checkout/reviews', server: ['HTTP_X_CSRF_TOKEN' => $csrf]);
        self::assertResponseStatusCodeSame(201);
    }

    public function testCommitPendingConflictIncludesPendingOrderId(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'conflict+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request('POST', '/api/v1/checkout/reviews', server: ['HTTP_X_CSRF_TOKEN' => $csrf]);
        $review = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/checkout/reviews/'.$review['reviewId'].'/commit',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        $commit = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request('POST', '/api/v1/checkout/reviews', server: ['HTTP_X_CSRF_TOKEN' => $csrf]);
        $review2 = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/checkout/reviews/'.$review2['reviewId'].'/commit',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(409);
        $problem = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($commit['orderId'], $problem['pendingOrderId'] ?? null);
    }

    public function testDuplicateCancelIsIdempotent(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'dupcancel+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 1], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request('POST', '/api/v1/checkout/reviews', server: ['HTTP_X_CSRF_TOKEN' => $csrf]);
        $review = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/checkout/reviews/'.$review['reviewId'].'/commit',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        $commit = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();
        $body = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('cancelled', $body['status']);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}