<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Payment\Application\TestStripePaymentGateway;
use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Reconcile Hosted Checkout after redirect using Stripe session retrieval (webhook fallback). */
final class CheckoutSessionConfirmTest extends WebTestCase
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

    public function testConfirmAfterStripeReportsPaidFulfillsOrderWithoutWebhook(): void
    {
        self::prepare();
        $client = static::createClient();
        $gateway = static::getContainer()->get(TestStripePaymentGateway::class);
        \assert($gateway instanceof TestStripePaymentGateway);

        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'confirm+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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

        $gateway->registerPaidCheckoutSession(
            $session['checkoutSessionId'],
            $commit['orderId'],
            'pi_confirm_'.bin2hex(random_bytes(4)),
        );

        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions/confirm',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['checkoutSessionId' => $session['checkoutSessionId']], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $confirmed = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('fulfilled', $confirmed['status']);

        $client->request('GET', '/api/v1/orders/'.$commit['orderId']);
        $detail = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('fulfilled', $detail['order']['status']);
        self::assertNotEmpty($detail['lines'][0]['keys'] ?? []);
    }

    public function testConfirmRejectsUnpaidStripeSession(): void
    {
        self::prepare();
        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $offerId = CommerceTestInventory::fixtureDemoOfferId()->toRfc4122();

        $client->request(
            'POST',
            '/api/v1/auth/register',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['email' => 'unpaid+'.bin2hex(random_bytes(4)).'@example.test', 'password' => 'longpassword12'], JSON_THROW_ON_ERROR),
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
            '/api/v1/orders/'.$commit['orderId'].'/checkout-sessions/confirm',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['checkoutSessionId' => $session['checkoutSessionId']], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(409);
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}