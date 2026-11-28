<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AdminUser;
use App\Form\SiteSettingsFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Cms\SiteSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/settings/website')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class SiteSettingsController extends AbstractController
{
    public function __construct(
        private readonly SiteSettingsRepository $settingsRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_site_settings', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $settings = $this->settingsRepository->getSingleton();
        $form = $this->createForm(SiteSettingsFormType::class, $settings);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->auditLogger->record($user, 'cms_site_settings', $settings->getId()->toRfc4122(), 'update');
            $this->addFlash('success', 'Website settings saved.');

            return $this->redirectToRoute('admin_site_settings');
        }

        return $this->render('admin/settings/website.html.twig', [
            'form' => $form,
        ]);
    }
}