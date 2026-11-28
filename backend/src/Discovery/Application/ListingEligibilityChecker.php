<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use Marketplace\Persistence\Entity\Catalog\Product;

/** LC-1 — listing/search eligibility (ADR-0169). */
final class ListingEligibilityChecker
{
    public function __construct(
        private readonly OfferEffectiveAvailability $offerAvailability,
    ) {
    }

    public function isListingEligible(Product $product): bool
    {
        foreach ($product->getOffers() as $offer) {
            if ($this->offerAvailability->isPurchasable($offer)) {
                return true;
            }
        }

        return false;
    }

    public function listingPriceCents(Product $product): ?int
    {
        $prices = [];
        foreach ($product->getOffers() as $offer) {
            if ($this->offerAvailability->isPurchasable($offer)) {
                $prices[] = $offer->getPriceCents();
            }
        }

        if ($prices === []) {
            return null;
        }

        return min($prices);
    }
}