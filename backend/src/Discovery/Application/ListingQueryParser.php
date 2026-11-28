<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Catalog\CatalogFacets;
use Symfony\Component\HttpFoundation\Request;

final class ListingQueryParser
{
    public const MAX_LIMIT = 48;

  private const SORT_VALUES = ['price_asc', 'price_desc', 'name_asc'];

    public function __construct(
        private readonly ProductCollectionMembershipResolver $collectionMembership,
    ) {
    }

    /**
     * @return ProductListingCriteria|\App\Discovery\Application\ListingQueryParseError
     */
    public function parseForStore(Request $request): ProductListingCriteria|ListingQueryParseError
    {
        $pagination = $this->parsePagination($request);
        if ($pagination instanceof ListingQueryParseError) {
            return $pagination;
        }

        $facets = $this->parseFacets($request);
        if ($facets instanceof ListingQueryParseError) {
            return $facets;
        }

        $price = $this->parsePriceBounds($request);
        if ($price instanceof ListingQueryParseError) {
            return $price;
        }

        $sort = $request->query->get('sort');
        if ($sort === null || $sort === '') {
            $sortValue = 'name_asc';
        } elseif (!\is_string($sort) || !\in_array($sort, self::SORT_VALUES, true)) {
            return ListingQueryParseError::invalidFilter('Unsupported sort value.');
        } else {
            $sortValue = $sort;
        }

        $collectionSlug = $request->query->get('collection');
        $collectionIds = null;
        if ($collectionSlug !== null && $collectionSlug !== '') {
            if (!\is_string($collectionSlug)) {
                return ListingQueryParseError::invalidFilter('Invalid collection.');
            }
            $collectionIds = $this->collectionMembership->resolveListingProductIds($collectionSlug);
            if ($collectionIds === null) {
                return ListingQueryParseError::invalidFilter('Unknown collection slug.');
            }
        }

        return new ProductListingCriteria(
            platforms: $facets['platforms'],
            regions: $facets['regions'],
            genres: $facets['genres'],
            minPriceCents: $price['min'],
            maxPriceCents: $price['max'],
            sort: $sortValue,
            limit: $pagination['limit'],
            offset: $pagination['offset'],
            collectionProductIds: $collectionIds,
        );
    }

    /**
     * @return array{q: string, criteria: ProductListingCriteria}|\App\Discovery\Application\ListingQueryParseError
     */
    public function parseForSearch(Request $request): array|ListingQueryParseError
    {
        $qRaw = $request->query->get('q');
        if (!\is_string($qRaw)) {
            return ListingQueryParseError::invalidQuery('Search query is required.');
        }
        $q = trim($qRaw);
        if ($q === '') {
            return ListingQueryParseError::invalidQuery('Search query must not be blank.');
        }
        if (mb_strlen($q) < 2) {
            return ListingQueryParseError::invalidQuery('Search query must be at least 2 characters.');
        }
        if (mb_strlen($q) > 128) {
            return ListingQueryParseError::invalidQuery('Search query must be at most 128 characters.');
        }

        $store = $this->parseForStore($request);
        if ($store instanceof ListingQueryParseError) {
            return $store;
        }

        $sort = $request->query->get('sort');
        $useRelevance = $sort === null || $sort === '';
        if ($useRelevance) {
            $store = new ProductListingCriteria(
                platforms: $store->platforms,
                regions: $store->regions,
                genres: $store->genres,
                minPriceCents: $store->minPriceCents,
                maxPriceCents: $store->maxPriceCents,
                sort: 'name_asc',
                limit: $store->limit,
                offset: $store->offset,
                collectionProductIds: null,
                useRelevanceRanking: true,
            );
        } else {
            $store = new ProductListingCriteria(
                platforms: $store->platforms,
                regions: $store->regions,
                genres: $store->genres,
                minPriceCents: $store->minPriceCents,
                maxPriceCents: $store->maxPriceCents,
                sort: $store->sort,
                limit: $store->limit,
                offset: $store->offset,
                collectionProductIds: null,
                useRelevanceRanking: false,
            );
        }

        return ['q' => $q, 'criteria' => $store];
    }

    /**
     * @return array{limit: int, offset: int}|ListingQueryParseError
     */
    private function parsePagination(Request $request): array|ListingQueryParseError
    {
        $limitRaw = $request->query->get('limit');
        if ($limitRaw === null || $limitRaw === '') {
            $limit = 24;
        } else {
            if (!\is_string($limitRaw) && !\is_int($limitRaw)) {
                return ListingQueryParseError::invalidPagination('Limit must be an integer.');
            }
            if (\is_string($limitRaw) && !ctype_digit($limitRaw)) {
                return ListingQueryParseError::invalidPagination('Limit must be an integer.');
            }
            $limit = (int) $limitRaw;
            if ($limit < 1 || $limit > self::MAX_LIMIT) {
                return ListingQueryParseError::invalidPagination('Limit is out of range.');
            }
        }

        $offsetRaw = $request->query->get('offset');
        if ($offsetRaw === null || $offsetRaw === '') {
            $offset = 0;
        } else {
            if (!\is_string($offsetRaw) && !\is_int($offsetRaw)) {
                return ListingQueryParseError::invalidPagination('Offset must be a non-negative integer.');
            }
            if (\is_string($offsetRaw) && !ctype_digit($offsetRaw)) {
                return ListingQueryParseError::invalidPagination('Offset must be a non-negative integer.');
            }
            $offset = (int) $offsetRaw;
        }

        return ['limit' => $limit, 'offset' => $offset];
    }

    /**
     * @return array{platforms: list<string>, regions: list<string>, genres: list<string>}|ListingQueryParseError
     */
    private function parseFacets(Request $request): array|ListingQueryParseError
    {
        $platforms = $this->parseMultiValue($request, 'platform', CatalogFacets::PLATFORMS);
        if ($platforms instanceof ListingQueryParseError) {
            return $platforms;
        }
        $regions = $this->parseMultiValue($request, 'region', CatalogFacets::REGIONS);
        if ($regions instanceof ListingQueryParseError) {
            return $regions;
        }
        $genres = $this->parseMultiValue($request, 'genre', CatalogFacets::GENRES);
        if ($genres instanceof ListingQueryParseError) {
            return $genres;
        }

        return ['platforms' => $platforms, 'regions' => $regions, 'genres' => $genres];
    }

    /**
     * @param list<string> $allowed
     *
     * @return list<string>|ListingQueryParseError
     */
    private function parseMultiValue(Request $request, string $name, array $allowed): array|ListingQueryParseError
    {
        if (!$request->query->has($name)) {
            return [];
        }

        $raw = $request->query->get($name);
        if ($raw === null || $raw === '') {
            return [];
        }

        /** @var list<string> $values */
        $values = \is_array($raw) ? $raw : [$raw];

        $normalized = [];
        foreach ($values as $value) {
            if (!\is_string($value)) {
                return ListingQueryParseError::invalidFilter("Invalid {$name} value.");
            }
            if (!\in_array($value, $allowed, true)) {
                return ListingQueryParseError::invalidFilter("Unsupported {$name} value.");
            }
            $normalized[] = $value;
        }

        return $normalized;
    }

    /**
     * @return array{min: ?int, max: ?int}|ListingQueryParseError
     */
    private function parsePriceBounds(Request $request): array|ListingQueryParseError
    {
        $min = $this->parseMoneyCents($request, 'minPriceCents');
        if ($min instanceof ListingQueryParseError) {
            return $min;
        }
        $max = $this->parseMoneyCents($request, 'maxPriceCents');
        if ($max instanceof ListingQueryParseError) {
            return $max;
        }
        if ($min !== null && $max !== null && $min > $max) {
            return ListingQueryParseError::invalidFilter('minPriceCents must not exceed maxPriceCents.');
        }

        return ['min' => $min, 'max' => $max];
    }

    private function parseMoneyCents(Request $request, string $name): int|ListingQueryParseError|null
    {
        $raw = $request->query->get($name);
        if ($raw === null || $raw === '') {
            return null;
        }
        if (!\is_string($raw) && !\is_int($raw)) {
            return ListingQueryParseError::invalidFilter("Invalid {$name}.");
        }
        if (\is_string($raw) && !ctype_digit($raw)) {
            return ListingQueryParseError::invalidFilter("Invalid {$name}.");
        }
        $cents = (int) $raw;
        if ($cents < 0) {
            return ListingQueryParseError::invalidFilter("Invalid {$name}.");
        }

        return $cents;
    }
}