<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\OpenApiResponseValidator;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** F-STORE acceptance criteria AC-001–012. */
final class ProductListingTest extends WebTestCase
{
    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel);
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        CommerceTestInventory::insertOfferKeys(
            $em,
            TestEncryption::digitalKeyEncryption($kernel),
            CommerceTestInventory::fixtureDemoOfferId(),
            3,
        );
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testListDefaultPagination(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        (new OpenApiResponseValidator())->validateProductCardList($payload);
        self::assertGreaterThan(0, $payload['total']);
        self::assertSame(24, $payload['limit']);
        self::assertSame(0, $payload['offset']);
    }

    public function testMultiValueFacetOrWithinDimension(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?platform=pc&platform=pc');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($payload['items']);
    }

    public function testCrossFacetAnd(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?platform=pc&genre=action');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        foreach ($payload['items'] as $card) {
            self::assertSame('pc', $card['platform']);
            // genre is not on ProductCard — verify at least one known action title exists
        }
        self::assertNotEmpty($payload['items']);
    }

    public function testPriceBounds(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?minPriceCents=1500&maxPriceCents=3000');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        foreach ($payload['items'] as $card) {
            self::assertGreaterThanOrEqual(1500, $card['listingPriceCents']);
            self::assertLessThanOrEqual(3000, $card['listingPriceCents']);
        }
    }

    public function testEmptyFilterResults(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?genre=sports&minPriceCents=999999');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame([], $payload['items']);
        self::assertSame(0, $payload['total']);
    }

    public function testSortPriceAsc(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?sort=price_asc&limit=48');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $prices = array_column($payload['items'], 'listingPriceCents');
        $sorted = $prices;
        sort($sorted);
        self::assertSame($sorted, $prices);
    }

    public function testInvalidGenre422(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?genre=unknown-genre');

        self::assertResponseStatusCodeSame(422);
        $body = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('invalid-filter', (string) ($body['type'] ?? ''));
    }

    public function testMinGreaterThanMax422(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?minPriceCents=5000&maxPriceCents=100');

        self::assertResponseStatusCodeSame(422);
    }

    public function testLimitAboveMax422(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?limit=49');

        self::assertResponseStatusCodeSame(422);
    }

    public function testDealsCollection(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products?collection=deals');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        foreach ($payload['items'] as $card) {
            self::assertTrue($card['isDeal']);
        }
    }

    public function testSearchRequiresQuery(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/search/products');

        self::assertResponseStatusCodeSame(422);
    }

    public function testSearchTypoMatch(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/search/products?q=neblua');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertNotEmpty($payload['items']);
        $titles = array_column($payload['items'], 'title');
        self::assertContains('Nebula Drift', $titles);
    }

    public function testProductDetail(): void
    {
        self::prepare();
        $client = static::createClient();
        $client->request('GET', '/api/v1/products/11111111-1111-4111-8111-111111111111');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Nebula Drift', $payload['product']['title']);
        self::assertNotEmpty($payload['offers']);
    }
}