<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Storefront;

final class FooterLinkKinds
{
    public const SPA_ROUTE = 'spa_route';

    public const LISTING_FILTER = 'listing_filter';

    public const LINK_GROUP = 'link_group';

    public const EXTERNAL = 'external';

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::SPA_ROUTE,
            self::LISTING_FILTER,
            self::LINK_GROUP,
            self::EXTERNAL,
        ];
    }

    /** @return array<string, string> */
    public static function adminChoices(): array
    {
        return [
            'Internal page' => self::SPA_ROUTE,
            'Store listing / filter' => self::LISTING_FILTER,
            'Link group (nested links)' => self::LINK_GROUP,
            'External link' => self::EXTERNAL,
        ];
    }

    public static function isValid(string $kind): bool
    {
        return \in_array($kind, self::all(), true);
    }
}