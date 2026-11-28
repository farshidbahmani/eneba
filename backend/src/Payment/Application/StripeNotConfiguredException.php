<?php

declare(strict_types=1);

namespace App\Payment\Application;

final class StripeNotConfiguredException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('STRIPE_SECRET_KEY is not configured. Add sk_test_… to backend/.env.local.');
    }
}