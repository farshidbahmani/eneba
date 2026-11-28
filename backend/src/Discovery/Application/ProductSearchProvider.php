<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Component\Uid\Uuid;

final class ProductSearchProvider
{
    private const SIMILARITY_THRESHOLD = 0.15;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductCardAssembler $productCardAssembler,
        private readonly ListingEligibilityChecker $eligibility,
        private readonly ProductListingProvider $listingProvider,
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, limit: int, offset: int}
     */
    public function search(string $query, ProductListingCriteria $criteria): array
    {
        if (!$criteria->useRelevanceRanking) {
            $ranked = $this->listingProvider->list($criteria);
            $filtered = [];
            $needle = mb_strtolower($query);
            foreach ($ranked['items'] as $card) {
                if (str_contains(mb_strtolower($card['title']), $needle)) {
                    $filtered[] = $card;
                }
            }

            return [
                'items' => array_slice($filtered, $criteria->offset, $criteria->limit),
                'total' => \count($filtered),
                'limit' => $criteria->limit,
                'offset' => $criteria->offset,
            ];
        }

        /** @var Connection $connection */
        $connection = $this->entityManager->getConnection();
        $sql = <<<'SQL'
            SELECT p.id::text AS id, similarity(lower(p.title), lower(:q)) AS score
            FROM catalog_product p
            WHERE similarity(lower(p.title), lower(:q)) >= :threshold
            ORDER BY score DESC, p.id ASC
        SQL;

        try {
            $matches = $connection->fetchAllAssociative($sql, [
                'q' => $query,
                'threshold' => self::SIMILARITY_THRESHOLD,
            ]);
        } catch (\Throwable) {
            $matches = $this->fallbackSubstringSearch($query);
        }

        $rows = [];
        foreach ($matches as $match) {
            $product = $this->entityManager->find(Product::class, Uuid::fromString($match['id']));
            if ($product === null || !$this->eligibility->isListingEligible($product)) {
                continue;
            }
            $listingPrice = $this->eligibility->listingPriceCents($product);
            if ($listingPrice === null) {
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
                'score' => (float) ($match['score'] ?? 1.0),
                'productId' => $product->getId()->toRfc4122(),
            ];
        }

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
     * @return list<array{id: string, score: float}>
     */
    private function fallbackSubstringSearch(string $query): array
    {
        /** @var list<Product> $products */
        $products = $this->entityManager->createQueryBuilder()
            ->select('p')
            ->from(Product::class, 'p')
            ->getQuery()
            ->getResult();

        $needle = mb_strtolower($query);
        $matches = [];
        foreach ($products as $product) {
            $title = mb_strtolower($product->getTitle());
            if (str_contains($title, $needle)) {
                $matches[] = [
                    'id' => $product->getId()->toRfc4122(),
                    'score' => 1.0,
                ];
            }
        }

        return $matches;
    }
}