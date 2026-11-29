<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Identity\Application\BuyerAuthenticator;
use App\Payment\Application\StripeCheckoutSessionExpiry;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class BuyerOrderCancellationService
{
    private const CANCELLABLE_STATUSES = ['pending_payment', 'payment_failed'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly OrderFulfillmentService $fulfillment,
        private readonly ReservationExpirationService $reservationExpiry,
        private readonly StripeCheckoutSessionExpiry $stripeSessionExpiry,
    ) {
    }

    /**
     * @return array{orderId: string, status: string}
     */
    public function cancel(Uuid $orderId): array
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            throw new CheckoutAuthException();
        }

        $this->reservationExpiry->expireOrderIfDue($orderId);

        return $this->entityManager->wrapInTransaction(function () use ($orderId, $buyer): array {
            /** @var CommerceOrder|null $order */
            $order = $this->entityManager->find(CommerceOrder::class, $orderId, lockMode: \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            if ($order === null || !$order->getBuyer()->getId()->equals($buyer->getId())) {
                throw new OrderNotFoundException();
            }

            if ($order->getStatus() === 'fulfilled') {
                throw new OrderCancellationNotAllowedException('Fulfilled orders cannot be cancelled.');
            }

            if ($order->getStatus() === 'cancelled') {
                return $this->wire($order);
            }

            if ($order->getStatus() === 'expired') {
                throw new OrderCancellationNotAllowedException('This checkout has already expired. You can start a new checkout.');
            }

            if (!\in_array($order->getStatus(), self::CANCELLABLE_STATUSES, true)) {
                throw new OrderCancellationNotAllowedException(
                    'This order cannot be cancelled. Open your order history for status.',
                );
            }

            if (\in_array($order->getPaymentStatus(), ['succeeded', 'paid'], true)) {
                throw new OrderCancellationNotAllowedException('Paid orders cannot be cancelled from checkout.');
            }

            $sessionId = $order->getStripeCheckoutSessionId() ?? '';
            if ($sessionId !== '') {
                $this->stripeSessionExpiry->expireOpenCheckoutSession($sessionId);
            }

            $this->fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled');

            return $this->wire($order);
        });
    }

    /**
     * @return array{orderId: string, status: string}
     */
    private function wire(CommerceOrder $order): array
    {
        return [
            'orderId' => $order->getId()->toRfc4122(),
            'status' => $order->getStatus(),
        ];
    }
}