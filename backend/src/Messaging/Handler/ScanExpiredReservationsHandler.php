<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Messaging\Message\ScanExpiredReservationsMessage;
use App\Order\Application\ReservationExpirationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ScanExpiredReservationsHandler
{
    public function __construct(
        private readonly ReservationExpirationService $expiration,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ScanExpiredReservationsMessage $message): void
    {
        $count = $this->expiration->expireDueReservations($message->batchSize);
        if ($count > 0) {
            $this->logger->info('Expired pending-payment reservations.', ['count' => $count]);
        }
    }
}