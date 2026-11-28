<?php

declare(strict_types=1);

namespace App\Service\Catalog;

use Marketplace\Persistence\Entity\Catalog\Product;

final class CatalogProductPayloadBuilder
{
    /** @return array<string, mixed> */
    public function toArray(Product $product): array
    {
        $offers = [];
        foreach ($product->getOffers() as $offer) {
            $offers[] = [
                'offerId' => $offer->getId()->toRfc4122(),
                'sellerName' => $offer->getSellerName(),
                'priceCents' => $offer->getPriceCents(),
                'availability' => $offer->getAvailability(),
            ];
        }

        usort(
            $offers,
            static fn (array $a, array $b) => $a['priceCents'] <=> $b['priceCents']
                ?: strcmp($a['offerId'], $b['offerId']),
        );

        $payload = [
            'productId' => $product->getId()->toRfc4122(),
            'title' => $product->getTitle(),
            'platform' => $product->getPlatform(),
            'region' => $product->getRegion(),
            'genre' => $product->getGenre(),
            'productType' => $product->getProductType(),
            'description' => $product->getDescription(),
            'thumbnailUrl' => $product->getThumbnailUrl(),
            'fullCoverUrl' => $product->getFullCoverUrl(),
            'releaseDate' => $product->getReleaseDate()->format('Y-m-d'),
            'publisher' => $product->getPublisher(),
            'salesCount' => $product->getSalesCount(),
            'isDeal' => $product->isDeal(),
            'offers' => $offers,
        ];

        $dev = $product->getDeveloper();
        if ($dev !== null && trim($dev) !== '') {
            $payload['developer'] = $dev;
        }

        $ref = $product->getReferencePriceCents();
        if ($ref !== null) {
            $payload['referencePriceCents'] = $ref;
        }

        return $payload;
    }
}