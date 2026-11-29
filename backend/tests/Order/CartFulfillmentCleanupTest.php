<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Payment\Application\TestStripePaymentGateway;
use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** ADR-0031: subtract purchased offer quantities from buyer cart on fulfilled. */
final class CartFulfillmentCleanupTest extends WebTestCase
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

    public function testFulfilledOrderSubtractsPurchasedLinesFromCart(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'cartclean+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 2], JSON_THROW_ON_ERROR),
        );
        $cartBefore = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertCount(1, $cartBefore['lines']);
        self::assertSame(2, $cartBefore['lines'][0]['quantity']);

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

        $eventId = 'evt_cart_'.bin2hex(random_bytes(4));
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
                        'payment_intent' => 'pi_cart_'.bin2hex(random_bytes(4)),
                        'metadata' => ['orderId' => $commit['orderId']],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/cart');
        $cartAfter = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        // Commit purchases the full cart snapshot (quantity 2); fulfilled lines are removed from the cart.
        self::assertSame([], $cartAfter['lines']);
    }

    public function testDuplicateWebhookDoesNotOverSubtractCart(): void
    {
        self::prepare();
        $client = static::createClient();
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'cartdup+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId, 'quantity' => 2], JSON_THROW_ON_ERROR),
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

        $eventId = 'evt_cart_dup_'.bin2hex(random_bytes(4));
        $payload = json_encode([
            'id' => $eventId,
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => $session['checkoutSessionId'],
                    'payment_status' => 'paid',
                        'payment_intent' => 'pi_cart_dup_'.bin2hex(random_bytes(4)),
                    'metadata' => ['orderId' => $commit['orderId']],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $client->request('POST', '/api/webhooks/stripe', server: ['CONTENT_TYPE' => 'application/json'], content: $payload);
        $client->request('POST', '/api/webhooks/stripe', server: ['CONTENT_TYPE' => 'application/json'], content: $payload);

        $client->request('GET', '/api/v1/cart');
        $cartAfter = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $cartAfter['lines']);
    }

    public function testConfirmFulfilledPathAlsoCleansCart(): void
    {
        self::prepare();
        $client = static::createClient();
        $gateway = static::getContainer()->get(TestStripePaymentGateway::class);
        \assert($gateway instanceof TestStripePaymentGateway);

        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();
        $csrf = $this->fetchCsrf($client);

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'cartconfirm+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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

        $gateway->registerPaidCheckoutSession(
            $session['checkoutSessionId'],
            $commit['orderId'],
            'pi_cart_confirm_'.bin2hex(random_bytes(4)),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions/confirm',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['checkoutSessionId' => $session['checkoutSessionId']], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $client->request('GET', '/api/v1/cart');
        $cartAfter = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $cartAfter['lines']);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}