<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Yaml\Yaml;

/**
 * Structural validation against docs/api/dist/openapi.bundled.yaml (MVP subset).
 */
final class OpenApiResponseValidator
{
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    /** @var array<string, mixed> */
    private array $spec;

    public function __construct(?string $bundledPath = null)
    {
        $path = $bundledPath ?? dirname(__DIR__, 3).'/docs/api/dist/openapi.bundled.yaml';
        $this->spec = Yaml::parseFile($path);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function validateShell(array $payload): void
    {
        $this->assertHasKeys($payload, ['navigation', 'footer', 'revision']);
        $this->assertIsInt($payload['revision']);
        $this->assertGreaterThan(0, $payload['revision']);

        foreach ($payload['navigation'] as $item) {
            $this->validateNavigationItem($item);
        }

        $this->assertHasKeys($payload['footer'], ['columns']);
        $this->assertIsArray($payload['footer']['columns']);
        foreach ($payload['footer']['columns'] as $column) {
            $this->assertHasKeys($column, ['id', 'sortOrder', 'links']);
            $this->assertUuid($column['id']);
            $this->assertIsInt($column['sortOrder']);
            foreach ($column['links'] as $link) {
                $this->validateFooterLink($link);
            }
        }
    }

    /**
     * @param array<string, mixed> $link
     */
    private function validateFooterLink(array $link): void
    {
        $this->assertHasKeys($link, ['id', 'label', 'sortOrder', 'linkKind']);
        $this->assertUuid($link['id']);
        if (isset($link['children'])) {
            foreach ($link['children'] as $child) {
                $this->validateFooterLink($child);
            }
        }
    }

    /**
     * @param array<string, mixed> $item
     */
    private function validateNavigationItem(array $item): void
    {
        $this->assertHasKeys($item, ['id', 'label', 'sortOrder', 'linkKind']);
        $this->assertUuid($item['id']);
        $this->assertEnum($item['linkKind'], ['spa_route', 'category_menu', 'listing_filter', 'external']);
        if (isset($item['children'])) {
            foreach ($item['children'] as $child) {
                $this->validateNavigationItem($child);
            }
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function validateHomepage(array $payload): void
    {
        $this->assertHasKeys($payload, ['sections']);
        $this->assertIsArray($payload['sections']);

        foreach ($payload['sections'] as $section) {
            $this->assertHasKeys($section, ['id', 'type', 'sortOrder', 'content']);
            $this->assertUuid($section['id']);
            $this->assertEnum($section['type'], ['banner', 'product_rail', 'category_shortcuts']);
            $this->assertIsInt($section['sortOrder']);

            match ($section['type']) {
                'banner' => $this->validateBannerSection($section['content']),
                'product_rail' => $this->validateProductRailSection($section['content']),
                'category_shortcuts' => $this->validateShortcutsSection($section['content']),
                default => throw new \InvalidArgumentException('Unknown section type'),
            };
        }

        if (isset($payload['categoryNavigation'])) {
            $this->validateCategoryNavigation($payload['categoryNavigation']);
        }
    }

    /**
     * @param array<string, mixed> $navigation
     */
    private function validateCategoryNavigation(array $navigation): void
    {
        $this->assertHasKeys($navigation, ['items']);
        $this->assertIsArray($navigation['items']);
        foreach ($navigation['items'] as $item) {
            $this->assertHasKeys($item, ['id', 'label', 'icon', 'href', 'linkKind', 'sortOrder']);
            $this->assertUuid($item['id']);
            $this->assertEnum($item['linkKind'], ['spa_route', 'listing_filter', 'external']);
            $this->validateCategoryNavIcon($item['icon']);
        }
    }

    /**
     * @param array<string, mixed> $icon
     */
    private function validateCategoryNavIcon(array $icon): void
    {
        $this->assertHasKeys($icon, ['type']);
        if ($icon['type'] === 'image') {
            $this->assertHasKeys($icon, ['imageUrl']);
        } elseif ($icon['type'] === 'svg') {
            $this->assertHasKeys($icon, ['svgMarkup']);
        } else {
            throw new \InvalidArgumentException('Unknown category nav icon type');
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    private function validateBannerSection(array $content): void
    {
        $this->assertHasKeys($content, ['banners']);
        foreach ($content['banners'] as $slide) {
            $this->assertHasKeys($slide, ['id', 'sortOrder', 'collapsedImageUrl', 'expandedImageUrl', 'href']);
            $this->assertUuid($slide['id']);
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    private function validateProductRailSection(array $content): void
    {
        $this->assertHasKeys($content, ['collectionSlug', 'items']);
        $this->assertIsArray($content['items']);
        foreach ($content['items'] as $card) {
            $this->validateProductCard($card);
        }
    }

    /**
     * @param array<string, mixed> $content
     */
    private function validateShortcutsSection(array $content): void
    {
        $this->assertHasKeys($content, ['items']);
        foreach ($content['items'] as $shortcut) {
            $this->assertHasKeys($shortcut, ['genre', 'label']);
            $this->assertEnum($shortcut['genre'], ['action', 'rpg', 'strategy', 'sports', 'adventure']);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function validateProductCardList(array $payload): void
    {
        $this->assertHasKeys($payload, ['items', 'total', 'limit', 'offset']);
        $this->assertIsArray($payload['items']);
        foreach ($payload['items'] as $card) {
            $this->validateProductCard($card);
        }
    }

    /**
     * @param array<string, mixed> $card
     */
    private function validateProductCard(array $card): void
    {
        foreach (['productId', 'title', 'thumbnailUrl', 'listingPriceCents', 'platform', 'region', 'isDeal'] as $key) {
            if (!\array_key_exists($key, $card)) {
                throw new \InvalidArgumentException("ProductCard missing key: {$key}");
            }
        }
        $this->assertUuid($card['productId']);
        $this->assertIsInt($card['listingPriceCents']);
        $this->assertIsBool($card['isDeal']);
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string>        $keys
     */
    private function assertHasKeys(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (!\array_key_exists($key, $data)) {
                throw new \InvalidArgumentException("Missing required key: {$key}");
            }
        }
    }

    private function assertUuid(string $value): void
    {
        if (!preg_match(self::UUID, $value)) {
            throw new \InvalidArgumentException("Invalid Uuid: {$value}");
        }
    }

    /**
     * @param list<string> $allowed
     */
    private function assertEnum(string $value, array $allowed): void
    {
        if (!\in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException("Value {$value} not in enum");
        }
    }

    private function assertIsInt(mixed $value): void
    {
        if (!\is_int($value)) {
            throw new \InvalidArgumentException('Expected integer');
        }
    }

    private function assertIsArray(mixed $value): void
    {
        if (!\is_array($value)) {
            throw new \InvalidArgumentException('Expected array');
        }
    }

    private function assertIsBool(mixed $value): void
    {
        if (!\is_bool($value)) {
            throw new \InvalidArgumentException('Expected bool');
        }
    }

    private function assertGreaterThan(int $floor, int $value): void
    {
        if ($value <= $floor) {
            throw new \InvalidArgumentException("Expected value greater than {$floor}, got {$value}.");
        }
    }
}