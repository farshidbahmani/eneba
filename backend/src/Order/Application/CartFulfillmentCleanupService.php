<?php

declare(strict_types=1);

namespace App\Order\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
final class CartFulfillmentCleanupService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CartRepository $carts,
    ) {
    }

    public function subtractFulfilledOrderLines(CommerceOrder $order): void
    {
        if ($order->getStatus() !== 'fulfilled') {
            return;
        }

        $buyer = $order->getBuyer();
        $cart = $this->carts->findOrCreateForBuyer($buyer);
        $changed = false;

        foreach ($order->getLines() as $orderLine) {
            $cartLine = $cart->findLineByOfferId($orderLine->getOfferId());
            if ($cartLine === null) {
                continue;
            }

            $remaining = $cartLine->getQuantity() - $orderLine->getQuantity();
            if ($remaining <= 0) {
                $cart->removeLine($cartLine);
                $this->entityManager->remove($cartLine);
            } else {
                $cartLine->setQuantity($remaining);
            }
            $changed = true;
        }

        if ($changed) {
            $cart->touch();
            $this->entityManager->flush();
        }
    }
}