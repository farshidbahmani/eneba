<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Entity\Catalog\Product;
use Doctrine\ORM\EntityManagerInterface;

final class ProductListingProvider
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductCardAssembler $productCardAssembler,
        private readonly ListingEligibilityChecker $eligibility,
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, limit: int, offset: int}
     */
    public function list(ProductListingCriteria $criteria): array
    {
        /** @var list<Product> $all */
        $all = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->leftJoin('p.offers', 'o')
            ->addSelect('o')
            ->getQuery()
            ->getResult();

        $rows = [];
        foreach ($all as $product) {
            if (!$this->eligibility->isListingEligible($product)) {
                continue;
            }
            $listingPrice = $this->eligibility->listingPriceCents($product);
            if ($listingPrice === null) {
                continue;
            }

            $id = $product->getId()->toRfc4122();
            if ($criteria->collectionProductIds !== null && !\in_array($id, $criteria->collectionProductIds, true)) {
                continue;
            }
            if ($criteria->platforms !== [] && !\in_array($product->getPlatform(), $criteria->platforms, true)) {
                continue;
            }
            if ($criteria->regions !== [] && !\in_array($product->getRegion(), $criteria->regions, true)) {
                continue;
            }
            if ($criteria->genres !== [] && !\in_array($product->getGenre(), $criteria->genres, true)) {
                continue;
            }
            if ($criteria->minPriceCents !== null && $listingPrice < $criteria->minPriceCents) {
                continue;
            }
            if ($criteria->maxPriceCents !== null && $listingPrice > $criteria->maxPriceCents) {
                continue;
            }

            $rows[] = [
                'product' => $product,
                'listingPriceCents' => $listingPrice,
                'productId' => $id,
            ];
        }

        usort(
            $rows,
            fn (array $a, array $b): int => $this->compareRows($a, $b, $criteria->sort),
        );

        $total = \count($rows);
        $slice = \array_slice($rows, $criteria->offset, $criteria->limit);
        $items = array_map(
            fn (array $row) => $this->productCardAssembler->toArray($row['product']),
            $slice,
        );

        return [
            'items' => $items,
            'total' => $total,
            'limit' => $criteria->limit,
            'offset' => $criteria->offset,
        ];
    }

    /**
     * @param array{product: Product, listingPriceCents: int, productId: string} $a
     * @param array{product: Product, listingPriceCents: int, productId: string} $b
     */
    private function compareRows(array $a, array $b, string $sort): int
    {
        $cmp = match ($sort) {
            'price_asc' => $a['listingPriceCents'] <=> $b['listingPriceCents'],
            'price_desc' => $b['listingPriceCents'] <=> $a['listingPriceCents'],
            default => strcasecmp($a['product']->getTitle(), $b['product']->getTitle()),
        };
        if ($cmp !== 0) {
            return $cmp;
        }

        return strcmp($a['productId'], $b['productId']);
    }
}