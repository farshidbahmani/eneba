<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class PendingCheckoutProductionReadinessTest extends WebTestCase
{
    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $encryption = TestEncryption::digitalKeyEncryption($kernel);
        CommerceTestInventory::insertOfferKeys($em, $encryption, CommerceTestInventory::fixtureDemoOfferId(), 5);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testLatePaymentWebhookAfterBuyerCancelRecordsInventoryConflict(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'latepay+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        $session = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();

        $eventId = 'evt_late_'.bin2hex(random_bytes(4));
        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => $eventId,
                'type' => 'checkout.session.completed',
                'data' => [
                    'object' => [
                        'id' => $session['checkoutSessionId'],
                        'payment_status' => 'paid',
                        'payment_intent' => 'pi_late_'.bin2hex(random_bytes(4)),
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        self::assertResponseIsSuccessful();
        $detail = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('inventory_conflict', $detail['order']['status']);
        self::assertSame('succeeded', $detail['order']['paymentStatus']);
        self::assertSame('failed', $detail['order']['fulfillmentStatus']);
        self::assertEmpty($detail['lines'][0]['keys'] ?? []);

        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => $eventId,
                'type' => 'checkout.session.completed',
                'data' => [
                    'object' => [
                        'id' => $session['checkoutSessionId'],
                        'payment_status' => 'paid',
                        'payment_intent' => 'pi_late_'.bin2hex(random_bytes(4)),
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        $detailAfterDuplicate = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('inventory_conflict', $detailAfterDuplicate['order']['status']);
    }

    public function testCancelIsForbiddenForAnotherBuyer(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'owner+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'intruder+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(404);
    }

    public function testCancelOnExpiredCheckoutReturnsConflict(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'expired+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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

        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);
        $order = $em->find(CommerceOrder::class, Uuid::fromString($commit['orderId']));
        self::assertInstanceOf(CommerceOrder::class, $order);
        $order->setReservationExpiresAt(new \DateTimeImmutable('-10 minutes'));
        $em->flush();
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(409);
    }

    public function testPendingOrderEndpointOmitsExpiredReservation(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'pendingexp+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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

        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);
        $order = $em->find(CommerceOrder::class, Uuid::fromString($commit['orderId']));
        self::assertInstanceOf(CommerceOrder::class, $order);
        $order->setReservationExpiresAt(new \DateTimeImmutable('-10 minutes'));
        $em->flush();
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client->request('GET', '/api/v1/checkout/pending-order');
        self::assertResponseStatusCodeSame(204);
        self::assertSame('', $client->getResponse()->getContent());

        $em = static::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);
        $em->clear();
        $order = $em->find(CommerceOrder::class, Uuid::fromString($commit['orderId']));
        self::assertInstanceOf(CommerceOrder::class, $order);
        self::assertSame('expired', $order->getStatus());
    }

    public function testFulfilledOrderCannotBeCancelled(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'fulfilled+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        $session = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $eventId = 'evt_fulfilled_'.bin2hex(random_bytes(4));
        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => $eventId,
                'type' => 'checkout.session.completed',
                'data' => [
                    'object' => [
                        'id' => $session['checkoutSessionId'],
                        'payment_status' => 'paid',
                        'payment_intent' => 'pi_ff_'.bin2hex(random_bytes(4)),
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/cancel',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(409);

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        $detail = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('fulfilled', $detail['order']['status']);
        self::assertNotEmpty($detail['lines'][0]['keys'] ?? []);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}