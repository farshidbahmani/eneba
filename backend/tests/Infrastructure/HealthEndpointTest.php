<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure;

use App\Tests\Support\DatabasePreparer;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthEndpointTest extends WebTestCase
{
    public function testLiveDoesNotTouchDatabase(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/v1/health/live');
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertSame('ok', $data['status'] ?? null);
    }

    public function testReadyAfterDatabasePrepare(): void
    {
        $client = static::createClient();
        DatabasePreparer::prepare($client->getKernel(), force: true);
        $client->request('GET', '/api/v1/health/ready');
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        self::assertSame('ok', $data['status'] ?? null);
    }
}