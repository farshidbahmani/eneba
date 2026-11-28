<?php

declare(strict_types=1);

namespace App\Discovery\Application;

final class ProductListingCriteria
{
    /**
     * @param list<string>      $platforms
     * @param list<string>      $regions
     * @param list<string>      $genres
     * @param list<string>|null $collectionProductIds RFC4122 ids in collection order when restricted
     */
    public function __construct(
        public readonly array $platforms = [],
        public readonly array $regions = [],
        public readonly array $genres = [],
        public readonly ?int $minPriceCents = null,
        public readonly ?int $maxPriceCents = null,
        public readonly string $sort = 'name_asc',
        public readonly int $limit = 24,
        public readonly int $offset = 0,
        public readonly ?array $collectionProductIds = null,
        public readonly bool $useRelevanceRanking = false,
    ) {
    }
}