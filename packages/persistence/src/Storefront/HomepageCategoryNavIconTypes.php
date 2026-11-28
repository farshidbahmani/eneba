<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Storefront;

final class HomepageCategoryNavIconTypes
{
    public const IMAGE = 'image';

    public const SVG = 'svg';

    /** @return list<string> */
    public static function all(): array
    {
        return [self::IMAGE, self::SVG];
    }

    public static function isValid(string $type): bool
    {
        return \in_array($type, self::all(), true);
    }

    /** @return array<string, string> */
    public static function adminChoices(): array
    {
        return [
            'Image from media library' => self::IMAGE,
            'Inline SVG markup' => self::SVG,
        ];
    }
}