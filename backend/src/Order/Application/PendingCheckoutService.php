<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Identity\Application\BuyerAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\CommerceOrder;

final class PendingCheckoutService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly ReservationExpirationService $reservationExpiry,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function currentPendingCheckout(): ?array
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            throw new CheckoutAuthException();
        }

        $order = $this->findPendingPaymentOrder($buyer);
        if ($order === null) {
            return null;
        }

        $this->reservationExpiry->expireOrderIfDue($order->getId());
        $this->entityManager->refresh($order);

        if ($order->getStatus() !== 'pending_payment') {
            return null;
        }

        return [
            'orderId' => $order->getId()->toRfc4122(),
            'status' => $order->getStatus(),
            'placedAt' => $order->getPlacedAt()->format(\DateTimeInterface::ATOM),
            'totalCents' => $order->getTotalCents(),
            'lineCount' => $order->getLines()->count(),
            'paymentStatus' => $order->getPaymentStatus(),
            'fulfillmentStatus' => $order->getFulfillmentStatus(),
            'reservationExpiresAt' => $order->getReservationExpiresAt()?->format(\DateTimeInterface::ATOM),
            'actions' => [
                'canContinuePayment' => true,
                'canCancel' => true,
            ],
        ];
    }

    public function findPendingOrderIdForBuyer(Buyer $buyer): ?string
    {
        $order = $this->findPendingPaymentOrder($buyer);

        return $order?->getId()->toRfc4122();
    }

    private function findPendingPaymentOrder(Buyer $buyer): ?CommerceOrder
    {
        $order = $this->entityManager->getRepository(CommerceOrder::class)->findOneBy([
            'buyer' => $buyer,
            'status' => 'pending_payment',
        ]);

        return $order instanceof CommerceOrder ? $order : null;
    }
}