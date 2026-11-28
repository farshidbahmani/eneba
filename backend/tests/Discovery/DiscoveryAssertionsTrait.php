<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;

trait DiscoveryAssertionsTrait
{
    private function assertShellContract(KernelBrowser $client): array
    {
        $client->request('GET', '/api/v1/storefront/shell');
        $this->assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($payload['navigation']);
        self::assertNotEmpty($payload['footer']['columns']);

        return $payload;
    }

    private function assertNestedNavigation(array $payload): void
    {
        $genres = null;
        foreach ($payload['navigation'] as $item) {
            if ($item['label'] === 'Genres') {
                $genres = $item;
                break;
            }
        }
        self::assertNotNull($genres);
        self::assertSame('category_menu', $genres['linkKind']);
        self::assertNotEmpty($genres['children']);
        self::assertSame('listing_filter', $genres['children'][0]['linkKind']);
    }

    private function assertFooterOrdering(array $payload): void
    {
        $sortOrders = array_column($payload['footer']['columns'], 'sortOrder');
        $sorted = $sortOrders;
        sort($sorted);
        self::assertSame($sorted, $sortOrders);

        foreach ($payload['footer']['columns'] as $column) {
            $linkOrders = array_column($column['links'], 'sortOrder');
            $sortedLinks = $linkOrders;
            sort($sortedLinks);
            self::assertSame($sortedLinks, $linkOrders);
        }
    }

    private function assertHomepageSections(KernelBrowser $client): array
    {
        $client->request('GET', '/api/v1/homepage');
        $this->assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $orders = array_column($payload['sections'], 'sortOrder');
        $sorted = $orders;
        sort($sorted, SORT_NUMERIC);
        self::assertSame($sorted, $orders);

        foreach ($payload['sections'] as $section) {
            self::assertNotSame('Hidden when empty', $section['title'] ?? null);
        }

        return $payload;
    }

    private function assertProductRails(array $payload): void
    {
        $bySlug = [];
        foreach ($payload['sections'] as $section) {
            if ($section['type'] === 'product_rail') {
                $bySlug[$section['content']['collectionSlug']] = $section['content']['items'];
            }
        }

        self::assertArrayHasKey('best-sellers', $bySlug);
        self::assertLessThanOrEqual(8, \count($bySlug['best-sellers']));

        self::assertArrayHasKey('deals', $bySlug);
        self::assertLessThanOrEqual(12, \count($bySlug['deals']));

        self::assertArrayHasKey('featured', $bySlug);
        self::assertGreaterThanOrEqual(1, \count($bySlug['featured']));
    }

    private function assertBannerSlides(array $payload): void
    {
        foreach ($payload['sections'] as $section) {
            if ($section['type'] !== 'banner') {
                continue;
            }
            self::assertSame(4, \count($section['content']['banners']));
            $orders = array_column($section['content']['banners'], 'sortOrder');
            $sorted = $orders;
            sort($sorted);
            self::assertSame($sorted, $orders);
        }
    }

    private function assertHideWhenEmpty(array $payload): void
    {
        $emptyVisible = null;
        foreach ($payload['sections'] as $section) {
            if (($section['title'] ?? null) === 'Empty rail visible') {
                $emptyVisible = $section;
                break;
            }
        }
        self::assertNotNull($emptyVisible);
        self::assertSame([], $emptyVisible['content']['items']);
    }
}