<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Repository\MediaAssetRepository;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Media\MediaAssetPresenter;
use App\Service\Media\MediaPublicUrlBuilder;
use App\Service\Media\MediaReferenceGuard;
use App\Service\Media\MediaStorageInterface;
use App\Service\Media\MediaUploader;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/media/api')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class MediaApiController extends AbstractController
{
    private const CSRF_ID = 'media_api';

    public function __construct(
        private readonly MediaAssetRepository $mediaRepository,
        private readonly MediaAssetPresenter $presenter,
        private readonly MediaUploader $uploader,
        private readonly MediaPublicUrlBuilder $urlBuilder,
        private readonly MediaReferenceGuard $referenceGuard,
        private readonly MediaStorageInterface $storage,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_media_api_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $q = $request->query->getString('q', '');
        $q = $q === '' ? null : $q;
        $type = $request->query->getString('type', '');
        $type = \in_array($type, ['image', 'video', 'audio', 'document', ''], true) && $type !== '' ? $type : null;

        $createdFrom = $this->parseDate($request->query->getString('from', ''));
        $createdTo = $this->parseDate($request->query->getString('to', ''), endOfDay: true);

        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(100, max(1, $request->query->getInt('limit', 24)));
        $offset = ($page - 1) * $limit;

        $total = $this->mediaRepository->countSearch($q, $type, $createdFrom, $createdTo);
        $assets = $this->mediaRepository->search($q, $type, $createdFrom, $createdTo, $limit, $offset);

        return $this->json([
            'items' => array_map(fn (MediaAsset $a) => $this->presenter->toArray($a), $assets),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    #[Route('/upload', name: 'admin_media_api_upload', methods: ['POST'])]
    public function upload(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        $this->assertCsrf($request);

        $file = $request->files->get('file');
        if ($file === null) {
            throw new BadRequestHttpException('Missing file.');
        }

        try {
            $asset = $this->uploader->upload($file);
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $this->entityManager->persist($asset);
        $this->entityManager->flush();

        $this->auditLogger->record($user, 'cms_media_asset', $asset->getId()->toRfc4122(), 'create', [
            'filename' => $asset->getOriginalFilename(),
        ]);

        return $this->json(['item' => $this->presenter->toArray($asset)], Response::HTTP_CREATED);
    }

    #[Route('/resolve-url', name: 'admin_media_api_resolve_url', methods: ['GET'])]
    public function resolveUrl(Request $request): JsonResponse
    {
        $id = $request->query->getString('id', '');
        if ($id === '') {
            throw new BadRequestHttpException('Missing id.');
        }

        $asset = $this->loadAsset($id);

        return $this->json([
            'id' => $asset->getId()->toRfc4122(),
            'url' => $this->urlBuilder->url($asset),
        ]);
    }

    #[Route('/{id}', name: 'admin_media_api_show', methods: ['GET'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function show(string $id): JsonResponse
    {
        $asset = $this->loadAsset($id);

        return $this->json(['item' => $this->presenter->toArray($asset)]);
    }

    #[Route('/{id}', name: 'admin_media_api_update', methods: ['PATCH'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function update(string $id, Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        $this->assertCsrf($request);
        $asset = $this->loadAsset($id);

        $payload = json_decode($request->getContent(), true);
        if (!\is_array($payload)) {
            throw new BadRequestHttpException('Invalid JSON body.');
        }

        if (isset($payload['filename']) && \is_string($payload['filename'])) {
            $name = trim($payload['filename']);
            if ($name === '' || mb_strlen($name) > 255) {
                throw new BadRequestHttpException('Invalid filename.');
            }
            $asset->setOriginalFilename($name);
        }

        if (array_key_exists('altText', $payload)) {
            $alt = $payload['altText'];
            $asset->setAltText(\is_string($alt) && $alt !== '' ? $alt : null);
        }

        $this->entityManager->flush();

        $this->auditLogger->record($user, 'cms_media_asset', $asset->getId()->toRfc4122(), 'update', [
            'filename' => $asset->getOriginalFilename(),
        ]);

        return $this->json(['item' => $this->presenter->toArray($asset)]);
    }

    #[Route('/{id}', name: 'admin_media_api_delete', methods: ['DELETE'], requirements: ['id' => '[0-9a-f\-]{36}'])]
    public function delete(string $id, Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        $this->assertCsrf($request);
        $asset = $this->loadAsset($id);

        $reasons = $this->referenceGuard->referenceReasons($asset);
        if ($reasons !== []) {
            return $this->json([
                'error' => 'Cannot delete: still referenced by '.implode(', ', $reasons).'.',
            ], Response::HTTP_CONFLICT);
        }

        $assetId = $asset->getId()->toRfc4122();
        $key = $asset->getStorageKey();
        $this->entityManager->remove($asset);
        $this->entityManager->flush();
        $this->storage->delete($key);

        $this->auditLogger->record($user, 'cms_media_asset', $assetId, 'delete', ['storageKey' => $key]);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    private function loadAsset(string $id): MediaAsset
    {
        if (!Uuid::isValid($id)) {
            throw $this->createNotFoundException();
        }

        $asset = $this->entityManager->find(MediaAsset::class, Uuid::fromString($id));
        if (!$asset instanceof MediaAsset) {
            throw $this->createNotFoundException();
        }

        return $asset;
    }

    private function assertCsrf(Request $request): void
    {
        $token = $request->headers->get('X-CSRF-Token') ?? $request->request->getString('_token', '');
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $token)) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
    }

    private function parseDate(string $value, bool $endOfDay = false): ?\DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw new BadRequestHttpException('Invalid date.');
        }

        if ($endOfDay) {
            return $date->setTime(23, 59, 59);
        }

        return $date->setTime(0, 0, 0);
    }
}