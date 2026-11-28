<?php

declare(strict_types=1);

namespace App\Messaging\Message;

/** Triggers a batch scan of pending-payment orders past reservation_expires_at. */
final readonly class ScanExpiredReservationsMessage
{
    public function __construct(
        public int $batchSize = 50,
    ) {
    }
}