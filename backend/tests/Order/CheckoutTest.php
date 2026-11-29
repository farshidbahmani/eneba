<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** F-CHECKOUT subset: review, commit, hosted Checkout Session, webhook fulfillment. */
final class CheckoutTest extends WebTestCase
{
    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $encryption = TestEncryption::digitalKeyEncryption($kernel);
        CommerceTestInventory::insertOfferKeys($em, $encryption, CommerceTestInventory::fixtureDemoOfferId(), 2);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testReviewCommitHostedCheckoutAndWebhookFulfillment(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'checkout+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

        $csrf = $this->fetchCsrf($client);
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
            '/api/v1/checkout/reviews',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(201);
        $review = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/checkout/reviews/'.$review['reviewId'].'/commit',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseStatusCodeSame(201);
        $commit = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('pending_payment', $commit['status']);

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf],
        );
        self::assertResponseIsSuccessful();
        $session = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($session['checkoutSessionId']);
        self::assertNotEmpty($session['checkoutUrl']);

        $eventId = 'evt_test_'.bin2hex(random_bytes(4));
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
                        'payment_intent' => 'pi_test_'.bin2hex(random_bytes(4)),
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        self::assertResponseIsSuccessful();
        $detail = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('fulfilled', $detail['order']['status']);
        self::assertNotEmpty($detail['lines'][0]['keys'] ?? []);

        // Duplicate webhook is idempotent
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
                        'payment_intent' => 'pi_test_dup',
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
    }

    public function testCheckoutSessionExpiredReleasesReservation(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'checkout-exp+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);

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

        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => 'evt_exp_'.bin2hex(random_bytes(4)),
                'type' => 'checkout.session.expired',
                'data' => ['object' => ['id' => $session['checkoutSessionId'], 'metadata' => ['orderId' => $commit['orderId']]]],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        $detail = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('cancelled', $detail['order']['status']);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}