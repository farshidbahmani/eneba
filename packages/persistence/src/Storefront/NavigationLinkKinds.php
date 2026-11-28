<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Storefront;

/** Allowed {@see NavigationItem::$linkKind} values for storefront header navigation. */
final class NavigationLinkKinds
{
    public const SPA_ROUTE = 'spa_route';

    /** Parent row that groups children (dropdown); {@see href} optional. */
    public const CATEGORY_MENU = 'category_menu';

    /** Internal store listing path or query (e.g. {@code /products?genre=rpg}). */
    public const LISTING_FILTER = 'listing_filter';

    /** Absolute http(s) URL opened in a new tab. */
    public const EXTERNAL = 'external';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::SPA_ROUTE,
            self::CATEGORY_MENU,
            self::LISTING_FILTER,
            self::EXTERNAL,
        ];
    }

    /** @return array<string, string> */
    public static function adminChoices(): array
    {
        return [
            'Internal page' => self::SPA_ROUTE,
            'Store listing / filter' => self::LISTING_FILTER,
            'Dropdown group (children only)' => self::CATEGORY_MENU,
            'External link' => self::EXTERNAL,
        ];
    }

    /** @return array<string, string> */
    public static function homepageCategoryNavChoices(): array
    {
        return [
            'Internal page' => self::SPA_ROUTE,
            'Store listing / filter' => self::LISTING_FILTER,
            'External link' => self::EXTERNAL,
        ];
    }

    public static function isValid(string $kind): bool
    {
        return \in_array($kind, self::all(), true);
    }
}