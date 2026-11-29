<?php

declare(strict_types=1);

namespace App\Tests\Catalog;

use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OfferEffectiveAvailabilityTest extends WebTestCase
{
    private const NEBULA_PRODUCT = '11111111-1111-4111-8111-111111111111';

    private static function prepare(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();
    }

    public function testProductDetailShowsOutOfStockWhenOfferHasNoKeys(): void
    {
        self::prepare();
        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $offerId = CommerceTestInventory::fixtureDemoOfferId();
        $em->createQuery('DELETE FROM Marketplace\Persistence\Entity\Inventory\DigitalKey k WHERE k.offerId = :offerId')
            ->setParameter('offerId', $offerId, 'uuid')
            ->execute();
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('GET', '/api/v1/products/'.self::NEBULA_PRODUCT);
        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $demo = null;
        foreach ($payload['offers'] as $offer) {
            if ($offer['offerId'] === $offerId->toRfc4122()) {
                $demo = $offer;
                break;
            }
        }
        self::assertNotNull($demo);
        self::assertSame('out_of_stock', $demo['availability']);
    }

    public function testProductDetailShowsInStockWhenKeysExist(): void
    {
        self::prepare();
        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $offerId = CommerceTestInventory::fixtureDemoOfferId();
        CommerceTestInventory::insertOfferKeys($em, TestEncryption::digitalKeyEncryption($kernel), $offerId, 2);
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('GET', '/api/v1/products/'.self::NEBULA_PRODUCT);
        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        $demo = null;
        foreach ($payload['offers'] as $offer) {
            if ($offer['offerId'] === $offerId->toRfc4122()) {
                $demo = $offer;
                break;
            }
        }
        self::assertNotNull($demo);
        self::assertSame('in_stock', $demo['availability']);
    }

    public function testAddToCartRejectedWhenNoDigitalKeys(): void
    {
        self::prepare();
        $kernel = self::bootKernel();
        $em = $kernel->getContainer()->get('doctrine')->getManager();
        $offerId = CommerceTestInventory::fixtureDemoOfferId();
        $em->createQuery('DELETE FROM Marketplace\Persistence\Entity\Inventory\DigitalKey k WHERE k.offerId = :offerId')
            ->setParameter('offerId', $offerId, 'uuid')
            ->execute();
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $csrf = $this->fetchCsrf($client);
        $client->request(
            'POST',
            '/api/v1/cart/lines',
            server: ['HTTP_X_CSRF_TOKEN' => $csrf, 'CONTENT_TYPE' => 'application/json'],
            content: json_encode(['offerId' => $offerId->toRfc4122(), 'quantity' => 1], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(422);
        $problem = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);
        self::assertStringContainsString('not available', strtolower($problem['detail'] ?? $problem['title'] ?? ''));
    }

    private function fetchCsrf($client): string
    {
        $client->request('GET', '/api/v1/csrf-token');
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true, 512, JSON_THROW_ON_ERROR);

        return $payload['csrfToken'];
    }
}