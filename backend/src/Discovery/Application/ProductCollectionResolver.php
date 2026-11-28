<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Entity\Catalog\Product;
use Marketplace\Persistence\Entity\Storefront\ProductCollection;
use Marketplace\Persistence\Entity\Storefront\ProductCollectionItem;
use Doctrine\ORM\EntityManagerInterface;

final class ProductCollectionResolver
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductCardAssembler $productCardAssembler,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function resolveItems(ProductCollection $collection): array
    {
        return match ($collection->getRuleType()) {
            ProductCollection::RULE_SALES_RANK => $this->resolveSalesRank($collection->getSlug()),
            ProductCollection::RULE_DEAL_CURATION => $this->resolveDealCuration($collection),
            ProductCollection::RULE_MANUAL => $this->resolveManual($collection),
            default => [],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveSalesRank(string $slug): array
    {
        $limit = $slug === 'best-sellers' ? 8 : 48;

        /** @var list<Product> $products */
        $products = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->orderBy('p.salesCount', 'DESC')
            ->addOrderBy('p.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_map(fn (Product $p) => $this->productCardAssembler->toArray($p), $products);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveDealCuration(ProductCollection $collection): array
    {
        $items = [];
        foreach ($collection->getItems() as $item) {
            $product = $item->getProduct();
            if (!$product->isDeal()) {
                continue;
            }
            $items[] = $this->productCardAssembler->toArray($product);
            if (\count($items) >= 12) {
                break;
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveManual(ProductCollection $collection): array
    {
        $cards = [];
        /** @var ProductCollectionItem $item */
        foreach ($collection->getItems() as $item) {
            $cards[] = $this->productCardAssembler->toArray($item->getProduct());
        }

        return $cards;
    }
}