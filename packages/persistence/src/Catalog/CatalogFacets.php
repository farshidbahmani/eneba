<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Catalog;

/** ADR-0141 MVP facet slugs (wire values). */
final class CatalogFacets
{
    /** @var list<string> */
    public const PLATFORMS = ['pc', 'ps5', 'xbox-series', 'switch'];

    /** @var list<string> */
    public const REGIONS = ['global', 'eu', 'us'];

    /** @var list<string> */
    public const GENRES = ['action', 'rpg', 'strategy', 'sports', 'adventure'];

    public const PRODUCT_TYPE_GAME_KEY = 'game_key';

    /** @var list<string> */
    public const PRODUCT_TYPES = [self::PRODUCT_TYPE_GAME_KEY];

    private function __construct()
    {
    }
}