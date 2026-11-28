<?php

declare(strict_types=1);

namespace App\Payment\Application;

final class StripeInvalidCheckoutUrlException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Stripe did not return a hosted checkout URL for this session.');
    }
}