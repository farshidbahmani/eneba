<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\FooterColumnFormType;
use App\Form\FooterLinkFormType;
use App\Form\FooterSettingsFormType;
use App\Form\FooterSocialLinkFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Storefront\FooterAdminTreeBuilder;
use App\Service\Storefront\FooterLinkTreeService;
use App\Service\Storefront\StorefrontShellCacheBumper;
use App\Validator\FooterLinkValidator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Marketplace\Persistence\Entity\Storefront\FooterSettings;
use Marketplace\Persistence\Entity\Storefront\FooterSocialLink;
use Marketplace\Persistence\Storefront\FooterLinkKinds;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/footer')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class FooterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FooterAdminTreeBuilder $treeBuilder,
        private readonly FooterLinkTreeService $linkTreeService,
        private readonly FooterLinkValidator $linkValidator,
        private readonly StorefrontShellCacheBumper $shellCacheBumper,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_footer_index', methods: ['GET'])]
    public function index(): Response
    {
        /** @var list<FooterSocialLink> $social */
        $social = $this->entityManager->getRepository(FooterSocialLink::class)->findBy([], ['sortOrder' => 'ASC', 'id' => 'ASC']);
        $settings = $this->resolveSettings();

        return $this->render('admin/footer/index.html.twig', [
            'columns' => $this->treeBuilder->buildColumns(),
            'socialLinks' => $social,
            'settings' => $settings,
        ]);
    }

    #[Route('/settings', name: 'admin_footer_settings', methods: ['GET', 'POST'])]
    public function settings(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $settings = $this->resolveSettings();
        $form = $this->createForm(FooterSettingsFormType::class, $settings);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
            $this->shellCacheBumper->bump();
            $this->auditLogger->record($user, 'storefront_footer_settings', $settings->getId()->toRfc4122(), 'update');
            $this->addFlash('success', 'Footer branding saved.');

            return $this->redirectToRoute('admin_footer_index');
        }

        return $this->render('admin/footer/settings.html.twig', [
            'form' => $form,
            'title' => 'Footer branding',
        ]);
    }

    #[Route('/columns/new', name: 'admin_footer_column_new', methods: ['GET', 'POST'])]
    public function newColumn(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $column = new FooterColumn(Uuid::v7());
        $column->setVisible(true);
        $form = $this->createForm(FooterColumnFormType::class, $column);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $column->setSortOrder($this->nextColumnSortOrder());
            $this->entityManager->persist($column);
            $this->entityManager->flush();
            $this->shellCacheBumper->bump();
            $this->auditLogger->record($user, 'storefront_footer_column', $column->getId()->toRfc4122(), 'create');
            $this->addFlash('success', 'Footer column created.');

            return $this->redirectToRoute('admin_footer_index');
        }

        return $this->render('admin/footer/column_form.html.twig', [
            'form' => $form,
            'title' => 'Add footer column',
        ]);
    }

    #[Route('/columns/{id}/edit', name: 'admin_footer_column_edit', methods: ['GET', 'POST'])]
    public function editColumn(Request $request, FooterColumn $column, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(FooterColumnFormType::class, $column);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->shellCacheBumper->bump();
            $this->auditLogger->record($user, 'storefront_footer_column', $column->getId()->toRfc4122(), 'update');
            $this->addFlash('success', 'Footer column saved.');

            return $this->redirectToRoute('admin_footer_index');
        }

        return $this->render('admin/footer/column_form.html.twig', [
            'form' => $form,
            'title' => 'Edit footer column',
            'column' => $column,
        ]);
    }

    #[Route('/columns/{id}/delete', name: 'admin_footer_column_delete', methods: ['POST'])]
    public function deleteColumn(Request $request, FooterColumn $column, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$column->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $id = $column->getId()->toRfc4122();
        $this->entityManager->remove($column);
        $this->entityManager->flush();
        $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_column', $id, 'delete');
        $this->addFlash('success', 'Footer column deleted.');

        return $this->redirectToRoute('admin_footer_index');
    }

    #[Route('/columns/{columnId}/links/new', name: 'admin_footer_link_new', methods: ['GET', 'POST'])]
    public function newLink(Request $request, string $columnId, #[CurrentUser] AdminUser $user): Response
    {
        $column = $this->entityManager->find(FooterColumn::class, Uuid::fromString($columnId));
        if (!$column instanceof FooterColumn) {
            throw $this->createNotFoundException();
        }

        $link = new FooterLink(Uuid::v7(), $column);
        $link->setVisible(true);
        $link->setLinkKind(FooterLinkKinds::SPA_ROUTE);
        $parentId = $request->query->getString('parent', '');
        if ($parentId !== '') {
            $parent = $this->entityManager->find(FooterLink::class, Uuid::fromString($parentId));
            if ($parent instanceof FooterLink && $parent->getColumn()->getId()->equals($column->getId())) {
                $link->setParent($parent);
            }
        }

        $form = $this->createForm(FooterLinkFormType::class, $link, ['column' => $column]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $this->linkValidator->validate($link);
            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash('error', $message);
                }
            } else {
                $link->setSortOrder($this->nextLinkSortOrder($column, $link->getParent()));
                $column->addLink($link);
                $this->entityManager->persist($link);
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_footer_link', $link->getId()->toRfc4122(), 'create');
                $this->addFlash('success', 'Footer link created.');

                return $this->redirectToRoute('admin_footer_index');
            }
        }

        return $this->render('admin/footer/link_form.html.twig', [
            'form' => $form,
            'title' => 'Add footer link',
            'column' => $column,
        ]);
    }

    #[Route('/links/{id}/edit', name: 'admin_footer_link_edit', methods: ['GET', 'POST'])]
    public function editLink(Request $request, FooterLink $link, #[CurrentUser] AdminUser $user): Response
    {
        $column = $link->getColumn();
        $form = $this->createForm(FooterLinkFormType::class, $link, ['column' => $column]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $errors = $this->linkValidator->validate($link);
            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash('error', $message);
                }
            } else {
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_footer_link', $link->getId()->toRfc4122(), 'update');
                $this->addFlash('success', 'Footer link saved.');

                return $this->redirectToRoute('admin_footer_index');
            }
        }

        return $this->render('admin/footer/link_form.html.twig', [
            'form' => $form,
            'title' => 'Edit footer link',
            'column' => $column,
            'link' => $link,
        ]);
    }

    #[Route('/links/{id}/delete', name: 'admin_footer_link_delete', methods: ['POST'])]
    public function deleteLink(Request $request, FooterLink $link, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$link->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $id = $link->getId()->toRfc4122();
        $this->entityManager->remove($link);
        $this->entityManager->flush();
        $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_link', $id, 'delete');
        $this->addFlash('success', 'Footer link deleted.');

        return $this->redirectToRoute('admin_footer_index');
    }

    #[Route('/social/new', name: 'admin_footer_social_new', methods: ['GET', 'POST'])]
    public function newSocial(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $social = new FooterSocialLink(Uuid::v7());
        $social->setVisible(true);
        $form = $this->createForm(FooterSocialLinkFormType::class, $social);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!preg_match('#^https?://#i', $social->getHref())) {
                $this->addFlash('error', 'Social links require an https:// URL.');
            } else {
                $social->setSortOrder($this->nextSocialSortOrder());
                $this->entityManager->persist($social);
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_footer_social', $social->getId()->toRfc4122(), 'create');
                $this->addFlash('success', 'Social link created.');

                return $this->redirectToRoute('admin_footer_index');
            }
        }

        return $this->render('admin/footer/social_form.html.twig', [
            'form' => $form,
            'title' => 'Add social link',
        ]);
    }

    #[Route('/social/{id}/edit', name: 'admin_footer_social_edit', methods: ['GET', 'POST'])]
    public function editSocial(Request $request, FooterSocialLink $social, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(FooterSocialLinkFormType::class, $social);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!preg_match('#^https?://#i', $social->getHref())) {
                $this->addFlash('error', 'Social links require an https:// URL.');
            } else {
                $this->entityManager->flush();
                $this->shellCacheBumper->bump();
                $this->auditLogger->record($user, 'storefront_footer_social', $social->getId()->toRfc4122(), 'update');
                $this->addFlash('success', 'Social link saved.');

                return $this->redirectToRoute('admin_footer_index');
            }
        }

        return $this->render('admin/footer/social_form.html.twig', [
            'form' => $form,
            'title' => 'Edit social link',
            'social' => $social,
        ]);
    }

    #[Route('/social/{id}/delete', name: 'admin_footer_social_delete', methods: ['POST'])]
    public function deleteSocial(Request $request, FooterSocialLink $social, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$social->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }
        $id = $social->getId()->toRfc4122();
        $this->entityManager->remove($social);
        $this->entityManager->flush();
        $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_social', $id, 'delete');
        $this->addFlash('success', 'Social link deleted.');

        return $this->redirectToRoute('admin_footer_index');
    }

    #[Route('/reorder/columns', name: 'admin_footer_reorder_columns', methods: ['POST'])]
    public function reorderColumns(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        if (!$this->isCsrfTokenValid('footer_reorder_columns', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }
        $payload = json_decode($request->getContent() ?: '', true);
        if (!\is_array($payload) || !isset($payload['columnIds']) || !\is_array($payload['columnIds'])) {
            return new JsonResponse(['error' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }

        /** @var list<FooterColumn> $columns */
        $columns = $this->entityManager->getRepository(FooterColumn::class)->findAll();
        $byId = [];
        foreach ($columns as $column) {
            $byId[$column->getId()->toRfc4122()] = $column;
        }
        if (\count($payload['columnIds']) !== \count($byId)) {
            return new JsonResponse(['error' => 'Include every column id.'], Response::HTTP_BAD_REQUEST);
        }
        foreach ($payload['columnIds'] as $index => $id) {
            if (!isset($byId[(string) $id])) {
                return new JsonResponse(['error' => 'Unknown column.'], Response::HTTP_BAD_REQUEST);
            }
            $byId[(string) $id]->setSortOrder($index * 10);
        }
        $this->entityManager->flush();
        $revision = $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_column', 'reorder', 'update');

        return new JsonResponse(['ok' => true, 'revision' => $revision]);
    }

    #[Route('/reorder/links', name: 'admin_footer_reorder_links', methods: ['POST'])]
    public function reorderLinks(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        if (!$this->isCsrfTokenValid('footer_reorder_links', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }
        $payload = json_decode($request->getContent() ?: '', true);
        if (!\is_array($payload) || !isset($payload['items']) || !\is_array($payload['items'])) {
            return new JsonResponse(['error' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }
        try {
            $this->linkTreeService->applyReorder($payload['items']);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
        $revision = $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_link', 'reorder', 'update');

        return new JsonResponse(['ok' => true, 'revision' => $revision]);
    }

    #[Route('/reorder/social', name: 'admin_footer_reorder_social', methods: ['POST'])]
    public function reorderSocial(Request $request, #[CurrentUser] AdminUser $user): JsonResponse
    {
        if (!$this->isCsrfTokenValid('footer_reorder_social', (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse(['error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }
        $payload = json_decode($request->getContent() ?: '', true);
        if (!\is_array($payload) || !isset($payload['ids']) || !\is_array($payload['ids'])) {
            return new JsonResponse(['error' => 'Invalid payload.'], Response::HTTP_BAD_REQUEST);
        }
        /** @var list<FooterSocialLink> $all */
        $all = $this->entityManager->getRepository(FooterSocialLink::class)->findAll();
        $byId = [];
        foreach ($all as $row) {
            $byId[$row->getId()->toRfc4122()] = $row;
        }
        if (\count($payload['ids']) !== \count($byId)) {
            return new JsonResponse(['error' => 'Include every social link id.'], Response::HTTP_BAD_REQUEST);
        }
        foreach ($payload['ids'] as $index => $id) {
            if (!isset($byId[(string) $id])) {
                return new JsonResponse(['error' => 'Unknown social link.'], Response::HTTP_BAD_REQUEST);
            }
            $byId[(string) $id]->setSortOrder($index * 10);
        }
        $this->entityManager->flush();
        $revision = $this->shellCacheBumper->bump();
        $this->auditLogger->record($user, 'storefront_footer_social', 'reorder', 'update');

        return new JsonResponse(['ok' => true, 'revision' => $revision]);
    }

    private function resolveSettings(): FooterSettings
    {
        $settings = $this->entityManager->find(FooterSettings::class, Uuid::fromString(FooterSettings::SINGLETON_ID));
        if (!$settings instanceof FooterSettings) {
            $settings = new FooterSettings(Uuid::fromString(FooterSettings::SINGLETON_ID));
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $settings;
    }

    private function nextColumnSortOrder(): int
    {
        $max = 0;
        foreach ($this->entityManager->getRepository(FooterColumn::class)->findAll() as $column) {
            $max = max($max, $column->getSortOrder());
        }

        return $max + 10;
    }

    private function nextLinkSortOrder(FooterColumn $column, ?FooterLink $parent): int
    {
        $max = 0;
        foreach ($column->getLinks() as $link) {
            $linkParent = $link->getParent();
            if (($parent === null && $linkParent !== null) || ($parent !== null && ($linkParent === null || !$linkParent->getId()->equals($parent->getId())))) {
                continue;
            }
            $max = max($max, $link->getSortOrder());
        }

        return $max + 10;
    }

    private function nextSocialSortOrder(): int
    {
        $max = 0;
        foreach ($this->entityManager->getRepository(FooterSocialLink::class)->findAll() as $row) {
            $max = max($max, $row->getSortOrder());
        }

        return $max + 10;
    }
}