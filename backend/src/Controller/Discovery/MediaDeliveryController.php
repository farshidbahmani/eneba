<?php

declare(strict_types=1);

namespace App\Controller\Discovery;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MediaDeliveryController extends AbstractController
{
    public function __construct(
        private readonly string $storageDir,
    ) {
    }

    #[Route('/media/{storageKey}', name: 'discovery_media_get', requirements: ['storageKey' => '.+'], methods: ['GET'])]
    public function serve(string $storageKey): Response
    {
        if ($storageKey === '' || str_contains($storageKey, '..') || str_starts_with($storageKey, '/')) {
            throw new NotFoundHttpException();
        }

        $path = $this->storageDir.\DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($storageKey));
        if (!is_file($path)) {
            throw new NotFoundHttpException();
        }

        $response = new BinaryFileResponse($path);
        $response->setPublic();
        $response->setMaxAge(3600);

        return $response;
    }
}