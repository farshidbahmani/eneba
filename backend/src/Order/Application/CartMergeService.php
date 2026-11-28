<?php

declare(strict_types=1);

namespace App\Order\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\Cart;
use Marketplace\Persistence\Entity\Order\CartLine;
use Symfony\Component\Uid\Uuid;

final class CartMergeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CartRepository $carts,
        private readonly InventoryKeyStockCounter $stockCounter,
    ) {
    }

    public function mergeGuestIntoBuyer(string $guestSessionKey, Buyer $buyer): void
    {
        if ($guestSessionKey === '') {
            return;
        }

        $guestCart = $this->entityManager->getRepository(Cart::class)->findOneBy([
            'sessionKey' => $guestSessionKey,
        ]);
        if ($guestCart === null || $guestCart->getLines()->isEmpty()) {
            return;
        }

        $buyerCart = $this->carts->findOrCreateForBuyer($buyer);

        foreach ($guestCart->getLines() as $guestLine) {
            $offerId = $guestLine->getOfferId();
            $existing = $buyerCart->findLineByOfferId($offerId);
            $summed = $guestLine->getQuantity() + ($existing?->getQuantity() ?? 0);
            $stock = $this->stockCounter->countAvailableForOffer($offerId);
            $finalQty = min(5, $summed, $stock);

            if ($finalQty <= 0) {
                if ($existing !== null) {
                    $buyerCart->removeLine($existing);
                    $this->entityManager->remove($existing);
                }
                continue;
            }

            if ($existing !== null) {
                $existing->setQuantity($finalQty);
            } else {
                $buyerCart->addLine(new CartLine($buyerCart, $offerId, $finalQty));
            }
        }

        $this->entityManager->remove($guestCart);
        $this->entityManager->flush();
    }
}