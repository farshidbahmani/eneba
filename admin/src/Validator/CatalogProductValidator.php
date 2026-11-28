<?php

declare(strict_types=1);

namespace App\Validator;

use Marketplace\Persistence\Catalog\CatalogFacets;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Product;

final class CatalogProductValidator
{
    /** @return list<string> */
    public function validate(Product $product): array
    {
        $errors = [];

        if (trim($product->getTitle()) === '') {
            $errors[] = 'Title is required.';
        }

        if (trim($product->getThumbnailUrl()) === '') {
            $errors[] = 'Thumbnail URL is required.';
        }

        if (trim($product->getFullCoverUrl()) === '') {
            $errors[] = 'Full cover URL is required.';
        }

        if (trim($product->getPublisher()) === '') {
            $errors[] = 'Publisher is required.';
        }

        if (trim($product->getDescription()) === '') {
            $errors[] = 'Description is required.';
        }

        if (!\in_array($product->getPlatform(), CatalogFacets::PLATFORMS, true)) {
            $errors[] = 'Invalid platform.';
        }

        if (!\in_array($product->getRegion(), CatalogFacets::REGIONS, true)) {
            $errors[] = 'Invalid region.';
        }

        if (!\in_array($product->getGenre(), CatalogFacets::GENRES, true)) {
            $errors[] = 'Invalid genre.';
        }

        if (!\in_array($product->getProductType(), CatalogFacets::PRODUCT_TYPES, true)) {
            $errors[] = 'Invalid product type.';
        }

        if ($product->getSalesCount() < 0) {
            $errors[] = 'Sales count cannot be negative.';
        }

        $ref = $product->getReferencePriceCents();
        if ($ref !== null && $ref < 0) {
            $errors[] = 'Reference price cannot be negative.';
        }

        if ($product->getOffers()->isEmpty()) {
            $errors[] = 'At least one seller offer is required.';
        }

        foreach ($product->getOffers() as $offer) {
            if (trim($offer->getSellerName()) === '') {
                $errors[] = 'Each offer requires a seller name.';
            }
            if ($offer->getPriceCents() < 0) {
                $errors[] = 'Offer prices cannot be negative.';
            }
            if (!OfferAvailability::isValid($offer->getAvailability())) {
                $errors[] = 'Invalid offer availability.';
            }
        }

        return $errors;
    }
}