<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use Marketplace\Persistence\Entity\Catalog\Product;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class ProductDetailProvider
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly OfferEffectiveAvailability $offerAvailability,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDetail(Uuid $productId): ?array
    {
        $product = $this->entityManager->find(Product::class, $productId);
        if ($product === null) {
            return null;
        }

        $offers = [];
        foreach ($product->getOffers() as $offer) {
            if ($offer->getAvailability() === 'inactive') {
                continue;
            }
            $offers[] = [
                'offerId' => $offer->getId()->toRfc4122(),
                'sellerName' => $offer->getSellerName(),
                'priceCents' => $offer->getPriceCents(),
                'availability' => $this->offerAvailability->forOffer($offer),
            ];
        }

        usort(
            $offers,
            static function (array $a, array $b): int {
                $price = $a['priceCents'] <=> $b['priceCents'];
                if ($price !== 0) {
                    return $price;
                }

                return strcmp($a['offerId'], $b['offerId']);
            },
        );

        return [
            'product' => [
                'productId' => $product->getId()->toRfc4122(),
                'title' => $product->getTitle(),
                'platform' => $product->getPlatform(),
                'region' => $product->getRegion(),
                'genre' => $product->getGenre(),
                'description' => $product->getDescription(),
                'thumbnailUrl' => $this->storedMediaUrls->resolve($product->getThumbnailUrl()),
                'fullCoverUrl' => $this->storedMediaUrls->resolve($product->getFullCoverUrl()),
                'releaseDate' => $product->getReleaseDate()->format('Y-m-d'),
                'publisher' => $product->getPublisher(),
                'developer' => $product->getDeveloper(),
            ],
            'offers' => $offers,
        ];
    }
}