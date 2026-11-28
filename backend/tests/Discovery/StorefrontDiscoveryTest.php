<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Tests\Support\DatabasePreparer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** AC-059–067 (PostgreSQL migrations + PHPUnit storefront fixtures). */
final class StorefrontDiscoveryTest extends WebTestCase
{
    use DiscoveryAssertionsTrait;

    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testShellReturnsNavigationAndFooter(): void
    {
        self::prepare();
        $client = static::createClient();
        $this->assertShellContract($client);
    }

    public function testNavigationNestedChildrenAndLinkKind(): void
    {
        self::prepare();
        $client = static::createClient();
        $payload = $this->assertShellContract($client);
        $this->assertNestedNavigation($payload);
    }

    public function testHomepageSectionsOrderedAndHiddenExcluded(): void
    {
        self::prepare();
        $client = static::createClient();
        $this->assertHomepageSections($client);
    }

    public function testProductRailsUseCollectionSlugsAndCaps(): void
    {
        self::prepare();
        $client = static::createClient();
        $payload = $this->assertHomepageSections($client);
        $this->assertProductRails($payload);
    }

    public function testCategoryShortcutsFromDatabase(): void
    {
        self::prepare();
        $client = static::createClient();
        $payload = $this->assertHomepageSections($client);
        $shortcutSection = null;
        foreach ($payload['sections'] as $section) {
            if ($section['type'] === 'category_shortcuts') {
                $shortcutSection = $section;
                break;
            }
        }
        self::assertNotNull($shortcutSection);
        self::assertNotEmpty($shortcutSection['content']['items']);
    }

    public function testBannerSectionHasOrderedSlides(): void
    {
        self::prepare();
        $client = static::createClient();
        $payload = $this->assertHomepageSections($client);
        $this->assertBannerSlides($payload);
    }

    public function testHideWhenEmptyPolicy(): void
    {
        self::prepare();
        $client = static::createClient();
        $payload = $this->assertHomepageSections($client);
        $this->assertHideWhenEmpty($payload);
    }
}