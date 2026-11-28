<?php

declare(strict_types=1);

namespace App\Payment\Application;

use Stripe\Checkout\Session;
use Stripe\Stripe;

final class LiveStripePaymentGateway implements StripePaymentGateway
{
    private const HOSTED_CHECKOUT_URL_PREFIX = 'https://checkout.stripe.com/';

    public function __construct(
        private readonly string $stripeSecretKey,
        private readonly string $kernelEnvironment,
    ) {
        if ($stripeSecretKey !== '' && $kernelEnvironment !== 'prod' && !str_starts_with($stripeSecretKey, 'sk_test_')) {
            throw new \InvalidArgumentException('STRIPE_SECRET_KEY must be a Stripe Test Mode key (sk_test_…) outside production.');
        }

        Stripe::setApiKey($this->stripeSecretKey);
    }

    public function createOrRetrieveCheckoutSession(
        string $checkoutSessionId,
        string $currency,
        array $lineItems,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
    ): array {
        if ($checkoutSessionId !== '') {
            $session = Session::retrieve($checkoutSessionId);
            $url = trim((string) ($session->url ?? ''));
            if ($url !== '' && ($session->status ?? '') === 'open') {
                return $this->wireHostedSession($session->id, $url);
            }
        }

        $stripeLineItems = [];
        foreach ($lineItems as $line) {
            $stripeLineItems[] = [
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $line['unitAmountCents'],
                    'product_data' => ['name' => $line['name']],
                ],
                'quantity' => $line['quantity'],
            ];
        }

        $session = Session::create([
            'mode' => 'payment',
            'line_items' => $stripeLineItems,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'metadata' => $metadata,
            'client_reference_id' => $metadata['orderId'] ?? null,
        ]);

        return $this->wireHostedSession($session->id, (string) ($session->url ?? ''));
    }

    /**
     * @return array{checkoutSessionId: string, checkoutUrl: string}
     */
    private function wireHostedSession(string $sessionId, string $checkoutUrl): array
    {
        $checkoutUrl = trim($checkoutUrl);
        if ($checkoutUrl === '' || !str_starts_with($checkoutUrl, self::HOSTED_CHECKOUT_URL_PREFIX)) {
            throw new StripeInvalidCheckoutUrlException();
        }

        return [
            'checkoutSessionId' => $sessionId,
            'checkoutUrl' => $checkoutUrl,
        ];
    }

    public function retrieveCheckoutSession(string $checkoutSessionId): array
    {
        $session = Session::retrieve($checkoutSessionId);

        $paymentIntent = $session->payment_intent;
        $paymentIntentId = '';
        if (\is_string($paymentIntent)) {
            $paymentIntentId = $paymentIntent;
        } elseif (\is_object($paymentIntent) && isset($paymentIntent->id)) {
            $paymentIntentId = (string) $paymentIntent->id;
        }

        $metadata = [];
        foreach ($session->metadata->toArray() as $key => $value) {
            $metadata[(string) $key] = (string) $value;
        }

        return [
            'id' => $session->id,
            'payment_status' => (string) ($session->payment_status ?? ''),
            'payment_intent' => $paymentIntentId,
            'metadata' => $metadata,
        ];
    }
}