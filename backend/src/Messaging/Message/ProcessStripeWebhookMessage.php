<?php

declare(strict_types=1);

namespace App\Messaging\Message;

final readonly class ProcessStripeWebhookMessage
{
    public function __construct(
        public string $eventId,
    ) {
    }
}