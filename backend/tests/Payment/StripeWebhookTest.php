<?php

declare(strict_types=1);

namespace App\Tests\Payment;

use App\Controller\Payment\StripeWebhookController;
use App\Payment\Application\StripeWebhookIngestionService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class StripeWebhookTest extends KernelTestCase
{
    public function testRejectsMissingSignatureWhenWebhookSecretConfigured(): void
    {
        self::bootKernel();
        $ingestion = self::getContainer()->get(StripeWebhookIngestionService::class);
        $controller = new StripeWebhookController($ingestion, 'whsec_configured', false);
        $request = Request::create(
            '/api/webhooks/stripe',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"id":"evt_1","type":"payment_intent.succeeded","data":{"object":{"id":"pi_1"}}}',
        );

        $response = $controller->handle($request);

        self::assertSame(400, $response->getStatusCode());
    }
}