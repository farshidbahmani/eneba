<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Messaging\Message\ProcessStripeWebhookMessage;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Payment\StripeWebhookEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Exception\TransportException;

final class StripeWebhookIngestionService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $bus,
        private readonly StripeWebhookProcessor $processor,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param array<string, mixed> $event
     */
    public function ingest(array $event): void
    {
        $eventId = (string) ($event['id'] ?? '');
        if ($eventId === '') {
            throw new \InvalidArgumentException('Missing Stripe event id.');
        }

        $inboxRow = $this->entityManager->find(StripeWebhookEvent::class, $eventId);
        if ($inboxRow !== null) {
            if ($inboxRow->isHandled()) {
                return;
            }

            $this->enqueueProcessing($eventId);

            return;
        }

        try {
            $this->entityManager->wrapInTransaction(function () use ($event, $eventId): void {
                $this->entityManager->persist(
                    new StripeWebhookEvent($eventId, new \DateTimeImmutable(), $event),
                );
                $this->entityManager->flush();
            });
        } catch (UniqueConstraintViolationException) {
            $inboxRow = $this->entityManager->find(StripeWebhookEvent::class, $eventId);
            if ($inboxRow === null || $inboxRow->isHandled()) {
                return;
            }

            $this->enqueueProcessing($eventId);

            return;
        }

        $this->enqueueProcessing($eventId);
    }

    private function enqueueProcessing(string $eventId): void
    {
        try {
            $this->bus->dispatch(new ProcessStripeWebhookMessage($eventId));
        } catch (TransportException|ExceptionInterface $exception) {
            $this->logger->warning('Messenger transport unavailable; processing Stripe webhook synchronously.', [
                'eventId' => $eventId,
            ]);
            $this->processor->processStoredEvent($eventId);
        }
    }
}