<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\NavigationItemFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Storefront\NavigationAdminTreeBuilder;
use App\Service\Storefront\NavigationTreeService;
use App\Service\Storefront\StorefrontShellCacheBumper;
use App\Validator\NavigationItemValidator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/navigation')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class NavigationController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly NavigationTreeService $treeService,
        private readonly NavigationAdminTreeBuilder $treeBuilder,
        private readonly NavigationItemValidator $validator,
        private readonly StorefrontShellCacheBumper $shellCacheBumper,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_navigation_index', methods: ['GET'])]
    public function index(): Response
    {
        $tree = $this->treeBuilder->build();

        return $this->render('admin/navigation/index.html.twig', [
            'tree' => $tree,
        ]);
    }

    #[Route('/new', name: 'admin_navigation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $item = new NavigationItem(Uuid::v7());
        $item->setVisible(true);
        $item->setLinkKind(NavigationLinkKinds::SPA_ROUTE);

        $parentId = $request->query->getString('parent', '');
        if ($parentId !== '') {
            $parent = $this->entityManager->find(NavigationItem::class, Uuid::fromString($parentId));
            if ($parent instanceof NavigationItem) {
                $item->setParent($parent);
            }
        }

        $form = $this->createForm(NavigationItemFormType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $this->validator->validate($item);
            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash('error', $message);
                }
            } else {
                if ($item->getParent() === null) {
                    $item->setSortOrder($this->nextRootSortOrder());
                } else {
                    $item->setSortOrder($this->nextChildSortOrder($item->getParent()));
                }
                $this->entityManager->persist($item);
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_navigation_item', $item->getId()->toRfc4122(), 'create');
                $this->addFlash('success', 'Navigation item created.');

                return $this->redirectToRoute('admin_navigation_index');
            }
        }

        return $this->render('admin/navigation/form.html.twig', [
            'form' => $form,
            'title' => 'Add navigation item',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_navigation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, NavigationItem $item, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(NavigationItemFormType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $this->validator->validate($item);
            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash('error', $message);
                }
            } else {
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_navigation_item', $item->getId()->toRfc4122(), 'update');
                $this->addFlash('success', 'Navigation item saved.');

                return $this->redirectToRoute('admin_navigation_index');
            }
        }

        return $this->render('admin/navigation/form.html.twig', [
            'form' => $form,
            'title' => 'Edit navigation item',
            'item' => $item,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_navigation_delete', methods: ['POST'])]
    public function delete(Request $request, NavigationItem $item, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$item->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $id = $item->getId()->toRfc4122();
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_navigation_item', $id, 'delete');
        $this->addFlash('success', 'Navigation item deleted.');

        return $this->redirectToRoute('admin_navigation_index');
    }

    #[Route('/reorder', name: 'admin_navigation_reorder', methods: ['POST'])]
    public function reorder(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        if (!$this->isCsrfTokenValid('navigation_reorder', (string) $request->headers->get('X-CSRF-Token', ''))) {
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
                'parentId' => isset($row['parentId']) && $row['parentId'] !== '' ? (string) $row['parentId'] : null,
                'sortOrder' => isset($row['sortOrder']) ? (int) $row['sortOrder'] : $index,
            ];
        }

        try {
            $this->treeService->applyReorder($rows);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $revision = $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_navigation_item', 'reorder', 'update');

        return new JsonResponse(['ok' => true, 'revision' => $revision]);
    }

    private function nextRootSortOrder(): int
    {
        $max = 0;
        foreach ($this->treeService->allItemsFlat() as $item) {
            if ($item->getParent() !== null) {
                continue;
            }
            $max = max($max, $item->getSortOrder());
        }

        return $max + 10;
    }

    private function nextChildSortOrder(NavigationItem $parent): int
    {
        $max = 0;
        foreach ($parent->getChildren() as $child) {
            $max = max($max, $child->getSortOrder());
        }

        return $max + 10;
    }
}