<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\MediaAssetEditFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Media\MediaPublicUrlBuilder;
use App\Service\Media\MediaReferenceGuard;
use App\Service\Media\MediaUploader;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/media')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class MediaController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaUploader $uploader,
        private readonly MediaReferenceGuard $referenceGuard,
        private readonly MediaPublicUrlBuilder $urlBuilder,
        private readonly AdminAuditLogger $auditLogger,
        private readonly \App\Service\Media\MediaStorageInterface $storage,
    ) {
    }

    #[Route('', name: 'admin_media_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->redirectToRoute('admin_dashboard', ['media' => '1']);
    }

    #[Route('/{id}/edit', name: 'admin_media_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MediaAsset $asset, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(MediaAssetEditFormType::class, $asset);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'cms_media_asset', $asset->getId()->toRfc4122(), 'update', [
                'altText' => $asset->getAltText(),
            ]);
            $this->addFlash('success', 'Media updated.');

            return $this->redirectToRoute('admin_media_index');
        }

        return $this->render('admin/media/edit.html.twig', [
            'asset' => $asset,
            'form' => $form,
            'publicUrl' => $this->urlBuilder->url($asset),
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_media_delete', methods: ['POST'])]
    public function delete(Request $request, MediaAsset $asset, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$asset->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $reasons = $this->referenceGuard->referenceReasons($asset);
        if ($reasons !== []) {
            $this->addFlash('error', 'Cannot delete: still referenced by '.implode(', ', $reasons).'.');

            return $this->redirectToRoute('admin_media_index');
        }

        $id = $asset->getId()->toRfc4122();
        $key = $asset->getStorageKey();
        $this->entityManager->remove($asset);
        $this->entityManager->flush();

        $this->storage->delete($key);

        $this->auditLogger->record($user, 'cms_media_asset', $id, 'delete', ['storageKey' => $key]);
        $this->addFlash('success', 'Media deleted.');

        return $this->redirectToRoute('admin_media_index');
    }
}