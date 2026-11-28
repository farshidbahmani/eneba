<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\SeoGlobalFormType;
use App\Form\SeoPageFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Cms\SeoGlobalRepository;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\SeoPage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/seo')]
#[IsGranted('ROLE_SEO_MANAGER')]
final class SeoController extends AbstractController
{
    public function __construct(
        private readonly SeoGlobalRepository $seoGlobalRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('/global', name: 'admin_seo_global', methods: ['GET', 'POST'])]
    public function global(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $seo = $this->seoGlobalRepository->getSingleton();
        $form = $this->createForm(SeoGlobalFormType::class, $seo);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'cms_seo_global', $seo->getId()->toRfc4122(), 'update');
            $this->addFlash('success', 'Global SEO settings saved.');

            return $this->redirectToRoute('admin_seo_global');
        }

        return $this->render('admin/seo/global.html.twig', ['form' => $form]);
    }

    #[Route('/pages', name: 'admin_seo_pages', methods: ['GET'])]
    public function pages(): Response
    {
        /** @var list<SeoPage> $pages */
        $pages = $this->entityManager->getRepository(SeoPage::class)->findBy([], ['pathPattern' => 'ASC']);

        return $this->render('admin/seo/pages.html.twig', ['pages' => $pages]);
    }

    #[Route('/pages/new', name: 'admin_seo_page_new', methods: ['GET', 'POST'])]
    public function newPage(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $page = new SeoPage(Uuid::v4(), '/');
        $form = $this->createForm(SeoPageFormType::class, $page);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($page);
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'cms_seo_page', $page->getId()->toRfc4122(), 'create', [
                'path' => $page->getPathPattern(),
            ]);
            $this->addFlash('success', 'Page SEO created.');

            return $this->redirectToRoute('admin_seo_pages');
        }

        return $this->render('admin/seo/page_form.html.twig', [
            'form' => $form,
            'title' => 'New page SEO',
        ]);
    }

    #[Route('/pages/{id}/edit', name: 'admin_seo_page_edit', methods: ['GET', 'POST'])]
    public function editPage(Request $request, SeoPage $page, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(SeoPageFormType::class, $page);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'cms_seo_page', $page->getId()->toRfc4122(), 'update');
            $this->addFlash('success', 'Page SEO updated.');

            return $this->redirectToRoute('admin_seo_pages');
        }

        return $this->render('admin/seo/page_form.html.twig', [
            'form' => $form,
            'title' => 'Edit page SEO',
        ]);
    }

    #[Route('/pages/{id}/delete', name: 'admin_seo_page_delete', methods: ['POST'])]
    public function deletePage(Request $request, SeoPage $page, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$page->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $id = $page->getId()->toRfc4122();
        $this->entityManager->remove($page);
        $this->entityManager->flush();
        $this->auditLogger->record($user, 'cms_seo_page', $id, 'delete');

        $this->addFlash('success', 'Page SEO deleted.');

        return $this->redirectToRoute('admin_seo_pages');
    }
}