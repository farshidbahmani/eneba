<?php

declare(strict_types=1);

namespace App\Controller\Payment;

use App\Payment\Application\StripeWebhookIngestionService;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StripeWebhookController extends AbstractController
{
    public function __construct(
        private readonly StripeWebhookIngestionService $ingestion,
        private readonly string $stripeWebhookSecret,
        private readonly bool $allowUnsignedWebhooks,
    ) {
    }

    #[Route('/api/webhooks/stripe', name: 'payment_stripe_webhook', methods: ['POST'])]
    public function handle(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = $request->headers->get('Stripe-Signature', '');

        try {
            if ($this->stripeWebhookSecret !== '') {
                if ($signature === '') {
                    return new Response('Missing signature', Response::HTTP_BAD_REQUEST);
                }
                $event = Webhook::constructEvent($payload, $signature, $this->stripeWebhookSecret);
                $eventArray = json_decode(json_encode($event, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
            } elseif ($this->allowUnsignedWebhooks) {
                $eventArray = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
                if (!\is_array($eventArray)) {
                    return new Response('Invalid payload', Response::HTTP_BAD_REQUEST);
                }
            } else {
                return new Response('Missing signature', Response::HTTP_BAD_REQUEST);
            }
        } catch (SignatureVerificationException|\JsonException) {
            return new Response('Invalid signature', Response::HTTP_BAD_REQUEST);
        }

        $this->ingestion->ingest($eventArray);

        return new Response('ok', Response::HTTP_OK);
    }
}