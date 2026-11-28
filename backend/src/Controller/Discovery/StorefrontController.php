<?php

declare(strict_types=1);

namespace App\Controller\Discovery;

use App\Discovery\Application\HomepageProvider;
use App\Discovery\Application\StorefrontMetaProvider;
use App\Discovery\Application\CachedStorefrontShellProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StorefrontController extends AbstractController
{
    public function __construct(
        private CachedStorefrontShellProvider $shellProvider,
        private HomepageProvider $homepageProvider,
        private StorefrontMetaProvider $metaProvider,
    ) {
    }

    #[Route('/api/v1/storefront/shell/revision', name: 'discovery_storefront_shell_revision_get', methods: ['GET'])]
    public function shellRevision(): JsonResponse
    {
        $revision = $this->shellProvider->etagRevision();
        $response = new JsonResponse(['revision' => $revision], Response::HTTP_OK);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/api/v1/storefront/shell', name: 'discovery_storefront_shell_get', methods: ['GET'])]
    public function shell(): JsonResponse
    {
        $revision = $this->shellProvider->etagRevision();
        $payload = [
            'revision' => $revision,
            ...$this->shellProvider->getShell(),
        ];
        $response = new JsonResponse($payload, Response::HTTP_OK);
        $response->setEtag('W/"shell-'.$revision.'"');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    #[Route('/api/v1/storefront/meta', name: 'discovery_storefront_meta_get', methods: ['GET'])]
    public function meta(): JsonResponse
    {
        return new JsonResponse($this->metaProvider->getMeta(), Response::HTTP_OK);
    }

    #[Route('/api/v1/homepage', name: 'discovery_homepage_get', methods: ['GET'])]
    public function homepage(): JsonResponse
    {
        return new JsonResponse($this->homepageProvider->getHomepage(), Response::HTTP_OK);
    }
}