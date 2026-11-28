<?php

declare(strict_types=1);

namespace App\Catalog\Application;

use App\Order\Application\InventoryKeyStockCounter;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Offer;

/** Storefront/cart purchasability from digital key inventory (ADR-0125). */
final class OfferEffectiveAvailability
{
    public function __construct(
        private readonly InventoryKeyStockCounter $stockCounter,
    ) {
    }

    public function forOffer(Offer $offer): string
    {
        $stored = $offer->getAvailability();
        if ($stored === OfferAvailability::INACTIVE) {
            return OfferAvailability::INACTIVE;
        }

        if ($stored === OfferAvailability::OUT_OF_STOCK) {
            return OfferAvailability::OUT_OF_STOCK;
        }

        $availableKeys = $this->stockCounter->countAvailableForOffer($offer->getId());

        return $availableKeys > 0 ? OfferAvailability::IN_STOCK : OfferAvailability::OUT_OF_STOCK;
    }

    public function isPurchasable(Offer $offer): bool
    {
        return $this->forOffer($offer) === OfferAvailability::IN_STOCK;
    }
}