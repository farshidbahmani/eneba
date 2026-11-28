<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\HomepageBannerSlideFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Media\MediaPublicUrlBuilder;
use App\Service\Media\StoredMediaUrlResolver;
use App\Service\Storefront\HomepageBannerService;
use App\Validator\BannerSlideValidator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Marketplace\Persistence\Entity\Storefront\BannerSlide;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/homepage/banners')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class HomepageBannerController extends AbstractController
{
    public function __construct(
        private readonly HomepageBannerService $bannerService,
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaPublicUrlBuilder $mediaUrls,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly BannerSlideValidator $validator,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_homepage_banners_index', methods: ['GET'])]
    public function index(): Response
    {
        $slides = $this->bannerService->allSlidesOrdered();
        $liveIds = $this->bannerService->liveStorefrontBannerIds();
        $previews = [];
        foreach ($slides as $slide) {
            $key = $slide->getId()->toRfc4122();
            $collapsed = $this->storedMediaUrls->resolve($slide->getCollapsedImageUrl());
            $expanded = $this->storedMediaUrls->resolve($slide->getExpandedImageUrl());
            $previews[$key] = [
                'collapsed' => $collapsed !== null && $collapsed !== '' ? $collapsed : null,
                'expanded' => $expanded !== null && $expanded !== '' ? $expanded : null,
            ];
        }

        return $this->render('admin/homepage/banners/index.html.twig', [
            'slides' => $slides,
            'liveIds' => array_flip($liveIds),
            'previews' => $previews,
            'storefrontSlotCount' => \Marketplace\Persistence\Storefront\HomepageBannerSlots::SLOT_COUNT,
        ]);
    }

    #[Route('/new', name: 'admin_homepage_banners_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $section = $this->bannerService->bannerSection();
        $slide = new BannerSlide(Uuid::v7(), $section);
        $slide->setVisible(true);
        $slide->setHref('/');
        $section->addBannerSlide($slide);

        return $this->handleForm($request, $user, $slide, 'Add homepage banner', isCreate: true);
    }

    #[Route('/{id}/edit', name: 'admin_homepage_banners_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, BannerSlide $slide, #[CurrentUser] AdminUser $user): Response
    {
        return $this->handleForm($request, $user, $slide, 'Edit homepage banner', isCreate: false);
    }

    #[Route('/{id}/delete', name: 'admin_homepage_banners_delete', methods: ['POST'])]
    public function delete(Request $request, BannerSlide $slide, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$slide->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $id = $slide->getId()->toRfc4122();
        $this->entityManager->remove($slide);
        $this->entityManager->flush();
        $this->auditLogger->record($user, 'storefront_banner_slide', $id, 'delete');
        $this->addFlash('success', 'Banner deleted.');

        return $this->redirectToRoute('admin_homepage_banners_index');
    }

    private function handleForm(
        Request $request,
        AdminUser $user,
        BannerSlide $slide,
        string $title,
        bool $isCreate,
    ): Response {
        $form = $this->createForm(HomepageBannerSlideFormType::class, $slide, [
            'include_sort_order' => !$isCreate,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->applyMediaSelection($form, $slide);

            $errors = $this->validator->validate($slide);
            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash('error', $message);
                }
            } else {
                if ($isCreate) {
                    $slide->setSortOrder($this->bannerService->nextSortOrder());
                    $this->entityManager->persist($slide);
                    $action = 'create';
                    $flash = 'Banner created.';
                } else {
                    $action = 'update';
                    $flash = 'Banner saved.';
                }
                $this->entityManager->flush();
                $this->auditLogger->record(
                    $user,
                    'storefront_banner_slide',
                    $slide->getId()->toRfc4122(),
                    $action,
                );
                $this->addFlash('success', $flash);

                return $this->redirectToRoute('admin_homepage_banners_index');
            }
        }

        $collapsedPreview = $this->storedMediaUrls->resolve($slide->getCollapsedImageUrl());
        $expandedPreview = $this->storedMediaUrls->resolve($slide->getExpandedImageUrl());

        return $this->render('admin/homepage/banners/form.html.twig', [
            'form' => $form,
            'title' => $title,
            'isCreate' => $isCreate,
            'collapsedPreview' => $collapsedPreview !== '' && $collapsedPreview !== null ? $collapsedPreview : null,
            'expandedPreview' => $expandedPreview !== '' && $expandedPreview !== null ? $expandedPreview : null,
        ]);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function applyMediaSelection(FormInterface $form, BannerSlide $slide): void
    {
        $collapsed = $form->get('collapsedImageMedia')->getData();
        if ($collapsed instanceof MediaAsset) {
            $built = $this->mediaUrls->url($collapsed);
            if ($built !== null) {
                $slide->setCollapsedImageUrl($built);
            }
        }

        $expanded = $form->get('expandedImageMedia')->getData();
        if ($expanded instanceof MediaAsset) {
            $built = $this->mediaUrls->url($expanded);
            if ($built !== null) {
                $slide->setExpandedImageUrl($built);
            }
        }
    }
}