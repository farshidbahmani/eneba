<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Order\Application\OrderFulfillmentService;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;

final class StripeCheckoutSessionFulfillment
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderFulfillmentService $fulfillment,
    ) {
    }

    /**
     * @param array<string, mixed> $sessionObject Stripe Checkout Session payload
     */
    public function fulfillFromPaidCheckoutSession(CommerceOrder $order, array $sessionObject): void
    {
        $paymentStatus = (string) ($sessionObject['payment_status'] ?? '');
        if ($paymentStatus !== 'paid') {
            return;
        }

        $piId = (string) ($sessionObject['payment_intent'] ?? '');
        if ($piId !== '') {
            $order->setStripePaymentIntentId($piId);
        }

        $sessionId = (string) ($sessionObject['id'] ?? '');
        if ($sessionId !== '' && $order->getStripeCheckoutSessionId() === null) {
            $order->setStripeCheckoutSessionId($sessionId);
        }

        $this->entityManager->flush();
        $this->fulfillment->allocateOnPaymentSuccess($order);
    }
}