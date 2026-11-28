<?php

declare(strict_types=1);

namespace App\Payment\Application;

use App\Identity\Application\BuyerAuthenticator;
use App\Order\Application\CheckoutAuthException;
use App\Order\Application\OrderNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class CheckoutSessionService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly StripePaymentGateway $stripe,
        private readonly string $frontendBaseUrl,
    ) {
    }

    /**
     * @return array{checkoutSessionId: string, checkoutUrl: string}
     */
    public function createForOrder(Uuid $orderId): array
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            throw new CheckoutAuthException();
        }

        $order = $this->entityManager->find(CommerceOrder::class, $orderId);
        if ($order === null || !$order->getBuyer()->getId()->equals($buyer->getId())) {
            throw new OrderNotFoundException();
        }

        if ($order->getStatus() !== 'pending_payment') {
            throw new PaymentNotAllowedException();
        }

        $orderIdWire = $order->getId()->toRfc4122();
        $lineItems = [];
        foreach ($order->getLines() as $line) {
            $lineItems[] = [
                'name' => $line->getProductTitle(),
                'unitAmountCents' => $line->getUnitPriceCents(),
                'quantity' => $line->getQuantity(),
            ];
        }

        $successUrl = rtrim($this->frontendBaseUrl, '/').'/checkout/success'
            .'?orderId='.urlencode($orderIdWire)
            .'&session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = rtrim($this->frontendBaseUrl, '/').'/checkout/cancel'
            .'?orderId='.urlencode($orderIdWire);

        $existingSession = $order->getStripeCheckoutSessionId() ?? '';
        $result = $this->stripe->createOrRetrieveCheckoutSession(
            $existingSession,
            'eur',
            $lineItems,
            ['orderId' => $orderIdWire],
            $successUrl,
            $cancelUrl,
        );

        $order->setStripeCheckoutSessionId($result['checkoutSessionId']);
        $this->entityManager->flush();

        return $result;
    }
}