<?php

declare(strict_types=1);

namespace App\Payment\Application;

/**
 * Uses Live Stripe when {@see STRIPE_SECRET_KEY} is set; otherwise falls back to test doubles (local PHPUnit-style flows).
 */
final class ResolvingStripePaymentGateway implements StripePaymentGateway
{
    public function __construct(
        private readonly LiveStripePaymentGateway $live,
        private readonly TestStripePaymentGateway $test,
        private readonly string $stripeSecretKey,
    ) {
    }

    public function createOrRetrieveCheckoutSession(
        string $checkoutSessionId,
        string $currency,
        array $lineItems,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
    ): array {
        if ($this->stripeSecretKey === '') {
            throw new StripeNotConfiguredException();
        }

        return $this->live->createOrRetrieveCheckoutSession(
            $checkoutSessionId,
            $currency,
            $lineItems,
            $metadata,
            $successUrl,
            $cancelUrl,
        );
    }

    public function retrieveCheckoutSession(string $checkoutSessionId): array
    {
        if ($this->stripeSecretKey === '') {
            throw new StripeNotConfiguredException();
        }

        return $this->live->retrieveCheckoutSession($checkoutSessionId);
    }
}