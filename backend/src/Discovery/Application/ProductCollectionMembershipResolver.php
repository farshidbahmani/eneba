<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Entity\Catalog\Product;
use Marketplace\Persistence\Entity\Storefront\ProductCollection;
use Marketplace\Persistence\Entity\Storefront\ProductCollectionItem;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Resolves storefront product collections for listing (no homepage row caps).
 */
final class ProductCollectionMembershipResolver
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ListingEligibilityChecker $eligibility,
    ) {
    }

    /**
     * @return list<string>|null RFC4122 product ids in display order, or null when slug unknown
     */
    public function resolveListingProductIds(string $slug): ?array
    {
        /** @var ProductCollection|null $collection */
        $collection = $this->entityManager->getRepository(ProductCollection::class)->findOneBy(['slug' => $slug]);
        if ($collection === null) {
            return null;
        }

        return match ($collection->getRuleType()) {
            ProductCollection::RULE_SALES_RANK => $this->salesRankIds(),
            ProductCollection::RULE_DEAL_CURATION => $this->dealCurationIds($collection),
            ProductCollection::RULE_MANUAL => $this->manualIds($collection),
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    private function salesRankIds(): array
    {
        /** @var list<Product> $products */
        $products = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->orderBy('p.salesCount', 'DESC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();

        $ids = [];
        foreach ($products as $product) {
            if ($this->eligibility->isListingEligible($product)) {
                $ids[] = $product->getId()->toRfc4122();
            }
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function dealCurationIds(ProductCollection $collection): array
    {
        $ids = [];
        /** @var ProductCollectionItem $item */
        foreach ($collection->getItems() as $item) {
            $product = $item->getProduct();
            if (!$product->isDeal() || !$this->eligibility->isListingEligible($product)) {
                continue;
            }
            $ids[] = $product->getId()->toRfc4122();
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    private function manualIds(ProductCollection $collection): array
    {
        $ids = [];
        /** @var ProductCollectionItem $item */
        foreach ($collection->getItems() as $item) {
            $product = $item->getProduct();
            if ($this->eligibility->isListingEligible($product)) {
                $ids[] = $product->getId()->toRfc4122();
            }
        }

        return $ids;
    }
}