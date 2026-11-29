<?php

declare(strict_types=1);

namespace App\Controller\Meta;

use App\Infrastructure\Health\ReadinessChecker;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController extends AbstractController
{
    public function __construct(
        private ReadinessChecker $readinessChecker,
    ) {
    }

    #[Route('/api/v1/health/live', name: 'meta_health_live_get', methods: ['GET'])]
    public function live(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok'], Response::HTTP_OK);
    }

    #[Route('/api/v1/health/ready', name: 'meta_health_ready_get', methods: ['GET'])]
    public function ready(): JsonResponse
    {
        if (!$this->readinessChecker->isReady()) {
            return new JsonResponse(
                [
                    'type' => 'about:blank',
                    'title' => 'Service Unavailable',
                    'status' => Response::HTTP_SERVICE_UNAVAILABLE,
                    'detail' => 'One or more required dependencies are not healthy.',
                ],
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Content-Type' => 'application/problem+json'],
            );
        }

        return new JsonResponse(['status' => 'ok'], Response::HTTP_OK);
    }
}