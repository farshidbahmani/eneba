<?php

declare(strict_types=1);

namespace App\Payment\Application;

use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;

final class StripeCheckoutSessionExpiry
{
    public function __construct(
        private readonly string $stripeSecretKey,
    ) {
        if ($stripeSecretKey !== '') {
            Stripe::setApiKey($stripeSecretKey);
        }
    }

    public function expireOpenCheckoutSession(string $checkoutSessionId): void
    {
        if ($checkoutSessionId === '' || $this->stripeSecretKey === '') {
            return;
        }

        try {
            $session = Session::retrieve($checkoutSessionId);
            if (($session->status ?? '') !== 'open') {
                return;
            }

            Session::expire($checkoutSessionId);
        } catch (ApiErrorException) {
            // Stripe may already have closed the session; cancellation still proceeds server-side.
        }
    }
}