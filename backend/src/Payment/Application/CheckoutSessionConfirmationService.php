<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Identity\Application\BuyerAuthenticator;
use App\Order\Application\CheckoutAuthException;
use App\Order\Application\OrderNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class CheckoutSessionConfirmationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly StripePaymentGateway $stripe,
        private readonly StripeCheckoutSessionFulfillment $fulfillment,
    ) {
    }

    /**
     * @return array{orderId: string, status: string, paymentStatus: string, fulfillmentStatus: string}
     */
    public function confirm(Uuid $orderId, string $checkoutSessionId): array
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            throw new CheckoutAuthException();
        }

        $order = $this->entityManager->find(CommerceOrder::class, $orderId);
        if ($order === null || !$order->getBuyer()->getId()->equals($buyer->getId())) {
            throw new OrderNotFoundException();
        }

        if ($order->getStatus() === 'fulfilled') {
            return $this->wire($order);
        }

        if ($checkoutSessionId === '') {
            throw new CheckoutSessionMismatchException('Missing checkout session id.');
        }

        $storedSession = $order->getStripeCheckoutSessionId() ?? '';
        if ($storedSession !== '' && $storedSession !== $checkoutSessionId) {
            throw new CheckoutSessionMismatchException('Checkout session does not match this order.');
        }

        $session = $this->stripe->retrieveCheckoutSession($checkoutSessionId);
        $sessionOrderId = (string) ($session['metadata']['orderId'] ?? '');
        if ($sessionOrderId !== $orderId->toRfc4122()) {
            throw new CheckoutSessionMismatchException('Checkout session is not for this order.');
        }

        if (($session['payment_status'] ?? '') !== 'paid') {
            throw new PaymentNotVerifiedException();
        }

        $this->fulfillment->fulfillFromPaidCheckoutSession($order, $session);

        $this->entityManager->refresh($order);

        return $this->wire($order);
    }

    /**
     * @return array{orderId: string, status: string, paymentStatus: string, fulfillmentStatus: string}
     */
    private function wire(CommerceOrder $order): array
    {
        return [
            'orderId' => $order->getId()->toRfc4122(),
            'status' => $order->getStatus(),
            'paymentStatus' => $order->getPaymentStatus(),
            'fulfillmentStatus' => $order->getFulfillmentStatus(),
        ];
    }
}