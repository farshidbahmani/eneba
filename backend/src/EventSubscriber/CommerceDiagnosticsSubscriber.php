<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Lightweight operational logging for commerce-critical routes (no PII / no key material).
 */
final class CommerceDiagnosticsSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => ['onResponse', -10],
        ];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/api/webhooks/stripe')
            && !str_starts_with($path, '/api/v1/checkout')
            && !preg_match('#^/api/v1/orders/[^/]+/checkout-sessions#', $path)) {
            return;
        }

        $status = $event->getResponse()->getStatusCode();
        $level = $status >= 500 ? 'error' : ($status >= 400 ? 'warning' : 'info');

        $this->logger->log($level, 'commerce.http', [
            'path' => $path,
            'method' => $event->getRequest()->getMethod(),
            'status' => $status,
        ]);
    }
}