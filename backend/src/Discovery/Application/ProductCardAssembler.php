<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use Marketplace\Persistence\Entity\Catalog\Product;

final class ProductCardAssembler
{
    public function __construct(
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly OfferEffectiveAvailability $offerAvailability,
    ) {
    }

    public function toArray(Product $product): array
    {
        $listingPriceCents = $this->resolveListingPriceCents($product);

        $card = [
            'productId' => $product->getId()->toRfc4122(),
            'title' => $product->getTitle(),
            'thumbnailUrl' => $this->storedMediaUrls->resolve($product->getThumbnailUrl()),
            'listingPriceCents' => $listingPriceCents,
            'platform' => $product->getPlatform(),
            'region' => $product->getRegion(),
            'isDeal' => $product->isDeal(),
        ];

        $ref = $product->getReferencePriceCents();
        if ($ref !== null) {
            $card['referencePriceCents'] = $ref;
        }

        return $card;
    }

    private function resolveListingPriceCents(Product $product): int
    {
        $eligible = [];
        foreach ($product->getOffers() as $offer) {
            if ($this->offerAvailability->isPurchasable($offer)) {
                $eligible[] = $offer->getPriceCents();
            }
        }

        if ($eligible === []) {
            return 0;
        }

        return min($eligible);
    }
}