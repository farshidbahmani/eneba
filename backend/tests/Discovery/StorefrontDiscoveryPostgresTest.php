<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\OpenApiResponseValidator;
use Doctrine\ORM\EntityManagerInterface;
use App\Tests\Support\StorefrontTestFixtures;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * AC-059–067 against PostgreSQL + OpenAPI structural checks.
 *
 * Requires verification Postgres on port 5433 (see scripts/verify-postgresql.ps1).
 */
final class StorefrontDiscoveryPostgresTest extends WebTestCase
{
    use DiscoveryAssertionsTrait;

    private static function prepare(): void
    {

        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testFullDiscoveryContractOnPostgres(): void
    {
        self::prepare();
        $client = static::createClient();
        $shell = $this->assertShellContract($client);
        $this->assertNestedNavigation($shell);
        $this->assertFooterOrdering($shell);

        $homepage = $this->assertHomepageSections($client);
        $this->assertProductRails($homepage);
        $this->assertBannerSlides($homepage);
        $this->assertHideWhenEmpty($homepage);

        $validator = new OpenApiResponseValidator();
        $validator->validateShell($shell);
        $validator->validateHomepage($homepage);
    }

    public function testFixturesIdempotencyOnPostgres(): void
    {
        self::prepare();
        $client = static::createClient();
        $em = $client->getContainer()->get('doctrine.orm.entity_manager');
        \assert($em instanceof EntityManagerInterface);

        $countsBefore = $this->tableCounts($em);
        $client->request('GET', '/api/v1/homepage');
        $homepageHashBefore = hash('sha256', (string) $client->getResponse()->getContent());

        StorefrontTestFixtures::applyIdempotentBaseline($em);

        $countsAfter = $this->tableCounts($em);
        self::assertSame($countsBefore, $countsAfter, 'Row counts must not change after second fixture apply.');

        $client->request('GET', '/api/v1/homepage');
        $homepageHashAfter = hash('sha256', (string) $client->getResponse()->getContent());
        self::assertSame($homepageHashBefore, $homepageHashAfter, 'Homepage payload must be unchanged after second fixture apply.');
    }

  /** @return array<string, int> */
    private function tableCounts(EntityManagerInterface $em): array
    {
        $tables = [
            'catalog_product',
            'catalog_offer',
            'storefront_navigation_item',
            'storefront_footer_column',
            'storefront_footer_link',
            'storefront_product_collection',
            'storefront_product_collection_item',
            'storefront_homepage_section',
            'storefront_banner_slide',
            'storefront_category_shortcut',
        ];

        $connection = $em->getConnection();
        $counts = [];
        foreach ($tables as $table) {
            $counts[$table] = (int) $connection->fetchOne('SELECT COUNT(*) FROM '.$table);
        }

        return $counts;
    }
}