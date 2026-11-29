<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Order\Application\OrderFulfillmentService;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Marketplace\Persistence\Entity\Payment\StripeWebhookEvent;
use Symfony\Component\Uid\Uuid;

final class StripeWebhookProcessor
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StripeCheckoutSessionFulfillment $checkoutFulfillment,
        private readonly OrderFulfillmentService $fulfillment,
    ) {
    }

    public function processStoredEvent(string $eventId): void
    {
        $this->entityManager->wrapInTransaction(function () use ($eventId): void {
            /** @var StripeWebhookEvent|null $stored */
            $stored = $this->entityManager->find(StripeWebhookEvent::class, $eventId);
            if ($stored === null) {
                return;
            }

            if ($stored->isHandled()) {
                return;
            }

            $event = $stored->getPayload();
            $type = (string) ($event['type'] ?? '');
            $object = $event['data']['object'] ?? null;
            if (\is_array($object)) {
                $this->dispatchBusinessEvent($type, $object);
            }

            $stored->markHandled(new \DateTimeImmutable());
            $this->entityManager->flush();
        });
    }

    /**
     * @param array<string, mixed> $object
     */
    private function dispatchBusinessEvent(string $type, array $object): void
    {
        $order = $this->resolveOrder($type, $object);
        if ($order === null) {
            return;
        }

        match ($type) {
            'checkout.session.completed' => $this->onCheckoutSessionCompleted($order, $object),
            'checkout.session.expired' => $this->fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled'),
            'checkout.session.async_payment_failed' => $this->fulfillment->releaseOnPaymentFailure($order, 'payment_failed', 'failed'),
            'payment_intent.succeeded' => $this->fulfillment->allocateOnPaymentSuccess($order),
            'payment_intent.payment_failed' => $this->fulfillment->releaseOnPaymentFailure($order, 'payment_failed', 'failed'),
            'payment_intent.canceled' => $this->fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled'),
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $object
     */
    private function onCheckoutSessionCompleted(CommerceOrder $order, array $object): void
    {
        $this->checkoutFulfillment->fulfillFromPaidCheckoutSession($order, $object);
    }

    /**
     * @param array<string, mixed> $object
     */
    private function resolveOrder(string $type, array $object): ?CommerceOrder
    {
        if (str_starts_with($type, 'checkout.session.')) {
            $orderId = (string) ($object['metadata']['orderId'] ?? $object['client_reference_id'] ?? '');
            if ($orderId !== '' && Uuid::isValid($orderId)) {
                $byMetadata = $this->entityManager->find(CommerceOrder::class, Uuid::fromString($orderId));
                if ($byMetadata !== null) {
                    $sessionId = (string) ($object['id'] ?? '');
                    $storedSession = $byMetadata->getStripeCheckoutSessionId() ?? '';
                    if (
                        $sessionId === ''
                        || $storedSession === ''
                        || $storedSession === $sessionId
                    ) {
                        return $byMetadata;
                    }
                }
            }

            $sessionId = (string) ($object['id'] ?? '');
            if ($sessionId !== '') {
                return $this->entityManager->getRepository(CommerceOrder::class)->findOneBy([
                    'stripeCheckoutSessionId' => $sessionId,
                ]);
            }

            return null;
        }

        $piId = (string) ($object['id'] ?? '');
        if ($piId === '') {
            return null;
        }

        return $this->entityManager->getRepository(CommerceOrder::class)->findOneBy([
            'stripePaymentIntentId' => $piId,
        ]);
    }
}