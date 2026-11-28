<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Storefront;

/** JSON shape stored on {@see HomepageCategoryNavItem::$iconConfig}. */
final class HomepageCategoryNavIconConfig
{
    public const KEY_TYPE = 'type';

    public const KEY_IMAGE_URL = 'imageUrl';

    public const KEY_SVG_MARKUP = 'svgMarkup';

    /** @return array{type: string, imageUrl: string, svgMarkup?: string} */
    public static function defaultImage(): array
    {
        return [
            self::KEY_TYPE => HomepageCategoryNavIconTypes::IMAGE,
            self::KEY_IMAGE_URL => '',
        ];
    }

    /** @return array{type: string, imageUrl: string} */
    public static function image(string $imageUrl): array
    {
        return [
            self::KEY_TYPE => HomepageCategoryNavIconTypes::IMAGE,
            self::KEY_IMAGE_URL => $imageUrl,
        ];
    }

    /** @return array{type: string, svgMarkup: string, imageUrl: string} */
    public static function svg(string $svgMarkup): array
    {
        return [
            self::KEY_TYPE => HomepageCategoryNavIconTypes::SVG,
            self::KEY_SVG_MARKUP => $svgMarkup,
            self::KEY_IMAGE_URL => '',
        ];
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function typeFromArray(array $config): string
    {
        $type = $config[self::KEY_TYPE] ?? HomepageCategoryNavIconTypes::IMAGE;

        return \is_string($type) ? $type : HomepageCategoryNavIconTypes::IMAGE;
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function imageUrlFromArray(array $config): string
    {
        $url = $config[self::KEY_IMAGE_URL] ?? '';

        return \is_string($url) ? $url : '';
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function svgMarkupFromArray(array $config): string
    {
        $markup = $config[self::KEY_SVG_MARKUP] ?? '';

        return \is_string($markup) ? $markup : '';
    }
}