<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\HomepageCategoryNavItemFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Media\MediaPublicUrlBuilder;
use App\Service\Media\StoredMediaUrlResolver;
use App\Service\Storefront\HomepageCategoryNavService;
use App\Validator\HomepageCategoryNavItemValidator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\InlineSvgSanitizer;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Marketplace\Persistence\Entity\Storefront\HomepageCategoryNavItem;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconConfig;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconTypes;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/homepage/category-navigation')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class HomepageCategoryNavController extends AbstractController
{
    public function __construct(
        private readonly HomepageCategoryNavService $navService,
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaPublicUrlBuilder $mediaUrls,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly HomepageCategoryNavItemValidator $validator,
        private readonly InlineSvgSanitizer $svgSanitizer,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_homepage_category_nav_index', methods: ['GET'])]
    public function index(): Response
    {
        $items = $this->navService->allOrdered();
        $iconPreviews = [];
        foreach ($items as $item) {
            $key = $item->getId()->toRfc4122();
            if ($item->getIconType() === HomepageCategoryNavIconTypes::SVG) {
                $iconPreviews[$key] = [
                    'type' => HomepageCategoryNavIconTypes::SVG,
                    'svg' => $item->getIconSvgMarkup(),
                ];
            } else {
                $resolved = $this->storedMediaUrls->resolve($item->getIconImageUrl());
                $iconPreviews[$key] = [
                    'type' => HomepageCategoryNavIconTypes::IMAGE,
                    'url' => $resolved !== null && $resolved !== '' ? $resolved : null,
                ];
            }
        }

        return $this->render('admin/homepage/category-nav/index.html.twig', [
            'items' => $items,
            'iconPreviews' => $iconPreviews,
        ]);
    }

    #[Route('/new', name: 'admin_homepage_category_nav_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $item = new HomepageCategoryNavItem(Uuid::v7());
        $item->setVisible(true);
        $item->setHref('/');
        $item->setLinkKind(NavigationLinkKinds::SPA_ROUTE);

        return $this->handleForm($request, $user, $item, 'Add category navigation item', isCreate: true);
    }

    #[Route('/{id}/edit', name: 'admin_homepage_category_nav_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, HomepageCategoryNavItem $item, #[CurrentUser] AdminUser $user): Response
    {
        return $this->handleForm($request, $user, $item, 'Edit category navigation item', isCreate: false);
    }

    #[Route('/{id}/delete', name: 'admin_homepage_category_nav_delete', methods: ['POST'])]
    public function delete(Request $request, HomepageCategoryNavItem $item, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$item->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $id = $item->getId()->toRfc4122();
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        $this->auditLogger->record($user, 'storefront_homepage_category_nav_item', $id, 'delete');
        $this->addFlash('success', 'Category navigation item deleted.');

        return $this->redirectToRoute('admin_homepage_category_nav_index');
    }

    #[Route('/reorder', name: 'admin_homepage_category_nav_reorder', methods: ['POST'], priority: 10)]
    public function reorder(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        if (!$this->isCsrfTokenValid('homepage_category_nav_reorder', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($request->getContent() ?: '', true);
        if (!\is_array($payload) || !isset($payload['items']) || !\is_array($payload['items'])) {
            return new JsonResponse(['error' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }

        $rows = [];
        foreach ($payload['items'] as $index => $row) {
            if (!\is_array($row) || !isset($row['id'])) {
                return new JsonResponse(['error' => 'Each item requires an id.'], Response::HTTP_BAD_REQUEST);
            }
            $rows[] = [
                'id' => (string) $row['id'],
                'sortOrder' => isset($row['sortOrder']) ? (int) $row['sortOrder'] : $index * 10,
            ];
        }

        try {
            $this->navService->applyReorder($rows);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $this->auditLogger->record($user, 'storefront_homepage_category_nav_item', 'reorder', 'update');

        return new JsonResponse(['ok' => true]);
    }

    private function handleForm(
        Request $request,
        AdminUser $user,
        HomepageCategoryNavItem $item,
        string $title,
        bool $isCreate,
    ): Response {
        $form = $this->createForm(HomepageCategoryNavItemFormType::class, $item);
        $form->get('iconType')->setData($item->getIconType());
        $form->get('iconSvgMarkup')->setData(
            $item->getIconType() === HomepageCategoryNavIconTypes::SVG ? $item->getIconSvgMarkup() : '',
        );
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $iconApplied = $this->applyIconFromForm($form, $item, $isCreate);
            if (!$iconApplied) {
                // flash already set
            } else {
                $errors = $this->validator->validate($item);
                if ($errors !== []) {
                    foreach ($errors as $message) {
                        $this->addFlash('error', $message);
                    }
                } else {
                    if ($isCreate) {
                        $item->setSortOrder($this->navService->nextSortOrder());
                        $this->entityManager->persist($item);
                        $action = 'create';
                        $flash = 'Category navigation item created.';
                    } else {
                        $action = 'update';
                        $flash = 'Category navigation item saved.';
                    }
                    $this->entityManager->flush();
                    $this->auditLogger->record(
                        $user,
                        'storefront_homepage_category_nav_item',
                        $item->getId()->toRfc4122(),
                        $action,
                    );
                    $this->addFlash('success', $flash);

                    return $this->redirectToRoute('admin_homepage_category_nav_index');
                }
            }
        }

        return $this->render('admin/homepage/category-nav/form.html.twig', [
            'form' => $form,
            'title' => $title,
            'isCreate' => $isCreate,
            'iconPreviewType' => $item->getIconType(),
            'iconPreviewUrl' => $this->resolveImagePreviewUrl($item),
            'iconPreviewSvg' => $item->getIconType() === HomepageCategoryNavIconTypes::SVG ? $item->getIconSvgMarkup() : null,
        ]);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function applyIconFromForm(FormInterface $form, HomepageCategoryNavItem $item, bool $isCreate): bool
    {
        $iconType = (string) $form->get('iconType')->getData();
        if (!HomepageCategoryNavIconTypes::isValid($iconType)) {
            $this->addFlash('error', 'Choose a valid icon source.');

            return false;
        }

        if ($iconType === HomepageCategoryNavIconTypes::SVG) {
            $raw = trim((string) $form->get('iconSvgMarkup')->getData());
            if ($raw === '' && !$isCreate) {
                $raw = $item->getIconSvgMarkup();
            }

            $sanitized = $this->svgSanitizer->sanitize($raw);
            if ($sanitized === null) {
                $this->addFlash('error', 'SVG markup is missing or could not be sanitized. Use a safe <svg> without scripts or external links.');

                return false;
            }

            $item->setIconConfig(HomepageCategoryNavIconConfig::svg($sanitized));

            return true;
        }

        $imageUrl = $item->getIconImageUrl();
        $media = $form->get('iconMedia')->getData();
        if ($media instanceof MediaAsset) {
            $built = $this->mediaUrls->url($media);
            if ($built !== null) {
                $imageUrl = $built;
            }
        }

        if (trim($imageUrl) === '') {
            $this->addFlash('error', 'Select an icon image from the media library.');

            return false;
        }

        $item->setIconConfig(HomepageCategoryNavIconConfig::image($imageUrl));

        return true;
    }

    private function resolveImagePreviewUrl(HomepageCategoryNavItem $item): ?string
    {
        if ($item->getIconType() !== HomepageCategoryNavIconTypes::IMAGE) {
            return null;
        }
        $resolved = $this->storedMediaUrls->resolve($item->getIconImageUrl());
        if ($resolved === null || $resolved === '') {
            return null;
        }

        return $resolved;
    }
}