<?php

declare(strict_types=1);

namespace App\Messaging\Handler;

use App\Messaging\Message\ProcessStripeWebhookMessage;
use App\Payment\Application\StripeWebhookProcessor;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ProcessStripeWebhookHandler
{
    public function __construct(
        private readonly StripeWebhookProcessor $processor,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ProcessStripeWebhookMessage $message): void
    {
        $this->logger->info('Processing Stripe webhook from queue.', ['eventId' => $message->eventId]);
        $this->processor->processStoredEvent($message->eventId);
    }
}