<?php

declare(strict_types=1);

namespace App\Payment\Application;

interface StripePaymentGateway
{
    /**
     * @param list<array{name: string, unitAmountCents: int, quantity: int}> $lineItems
     * @param array<string, string>                                         $metadata
     *
     * @return array{checkoutSessionId: string, checkoutUrl: string}
     */
    public function createOrRetrieveCheckoutSession(
        string $checkoutSessionId,
        string $currency,
        array $lineItems,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
    ): array;

    /**
     * @return array{id: string, payment_status: string, payment_intent: string, metadata: array<string, string>}
     */
    public function retrieveCheckoutSession(string $checkoutSessionId): array;
}