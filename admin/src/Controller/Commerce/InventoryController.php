<?php

declare(strict_types=1);

namespace App\Controller\Commerce;

use App\Entity\AdminUser;
use App\Form\DigitalKeyImportFormType;
use App\Repository\Catalog\OfferRepository;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Inventory\DigitalKeyImportService;
use App\Service\Inventory\OfferAvailabilitySyncService;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commerce/inventory')]
#[IsGranted('ROLE_ADMIN')]
final class InventoryController extends AbstractController
{
    public function __construct(
        private readonly OfferRepository $offers,
        private readonly DigitalKeyImportService $importService,
        private readonly OfferAvailabilitySyncService $availabilitySync,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_commerce_inventory_index', methods: ['GET'])]
    public function index(): Response
    {
        $rows = [];
        foreach ($this->offers->findAllWithProductOrdered() as $offer) {
            $rows[] = [
                'offer' => $offer,
                'stock' => $this->importService->stockSummary($offer),
            ];
        }

        return $this->render('admin/commerce/inventory/index.html.twig', ['rows' => $rows]);
    }

    #[Route('/offer/{id}', name: 'admin_commerce_inventory_offer', methods: ['GET', 'POST'])]
    public function offer(
        Request $request,
        Offer $offer,
        #[CurrentUser] AdminUser $user,
    ): Response {
        $form = $this->createForm(DigitalKeyImportFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $result = $this->importService->importPlaintextKeys(
                $offer,
                (string) $form->get('plaintextKeys')->getData(),
            );
            $this->auditLogger->record($user, 'digital_key', $offer->getId()->toRfc4122(), 'import', [
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
            ]);
            if ($result['imported'] > 0) {
                $this->addFlash('success', sprintf('Imported %d encrypted key(s).', $result['imported']));
            }
            foreach ($result['errors'] as $error) {
                $this->addFlash('warning', $error);
            }

            return $this->redirectToRoute('admin_commerce_inventory_offer', ['id' => $offer->getId()]);
        }

        return $this->render('admin/commerce/inventory/offer.html.twig', [
            'offer' => $offer,
            'stock' => $this->importService->stockSummary($offer),
            'importForm' => $form,
        ]);
    }

    #[Route('/sync-all', name: 'admin_commerce_inventory_sync_all', methods: ['POST'])]
    public function syncAll(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        if (!$this->isCsrfTokenValid('inventory_sync_all', (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $updated = $this->availabilitySync->syncAllOffers();
        $this->auditLogger->record($user, 'catalog_offer', 'all', 'sync_availability', ['updated' => $updated]);
        $this->addFlash('success', sprintf('Availability synced for %d offer(s).', $updated));

        return $this->redirectToRoute('admin_commerce_inventory_index');
    }
}