<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Tests\Support\DatabasePreparer;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Payment\StripeWebhookEvent;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StripeWebhookIngestionTest extends WebTestCase
{
    public function testInboxPersistsPayloadAndMarksHandledAfterProcessing(): void
    {
        $client = static::createClient();
        DatabasePreparer::prepare($client->getKernel(), force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);

        $eventId = 'evt_ingest_'.bin2hex(random_bytes(4));
        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => $eventId,
                'type' => 'payment_intent.succeeded',
                'data' => ['object' => ['id' => 'pi_orphan_'.bin2hex(random_bytes(3))]],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();

        $row = $em->find(StripeWebhookEvent::class, $eventId);
        self::assertNotNull($row);
        self::assertSame($eventId, $row->getPayload()['id']);
        self::assertNotNull($row->getHandledAt());

        $client->request(
            'POST',
            '/api/webhooks/stripe',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode([
                'id' => $eventId,
                'type' => 'payment_intent.succeeded',
                'data' => ['object' => ['id' => 'pi_dup']],
            ], JSON_THROW_ON_ERROR),
        );
        self::assertResponseIsSuccessful();
        $em->clear();
        $row = $em->find(StripeWebhookEvent::class, $eventId);
        self::assertNotNull($row);
        self::assertNotNull($row->getHandledAt());
    }
}