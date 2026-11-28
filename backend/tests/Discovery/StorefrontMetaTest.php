<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Tests\Support\DatabasePreparer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StorefrontMetaTest extends WebTestCase
{
    public function testMetaEndpointReturnsIdentityAndSeo(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('GET', '/api/v1/storefront/meta');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);

        self::assertNotEmpty($payload['websiteName']);
        self::assertArrayHasKey('seo', $payload);
        self::assertNotEmpty($payload['seo']['defaultMetaTitle']);
        self::assertIsArray($payload['pageSeo']);
    }
}