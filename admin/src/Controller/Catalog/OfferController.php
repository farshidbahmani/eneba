<?php

declare(strict_types=1);

namespace App\Controller\Catalog;

use App\Repository\Catalog\OfferRepository;
use Marketplace\Persistence\Inventory\DigitalKeyStockCounter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/catalog/offers')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class OfferController extends AbstractController
{
    public function __construct(
        private readonly OfferRepository $offers,
        private readonly DigitalKeyStockCounter $stockCounter,
    ) {
    }

    #[Route('', name: 'admin_catalog_offers_index', methods: ['GET'])]
    public function index(): Response
    {
        $offerList = $this->offers->findAllWithProductOrdered();
        $stock = [];
        foreach ($offerList as $offer) {
            $stock[$offer->getId()->toRfc4122()] = $this->stockCounter->countAvailableForOffer($offer->getId());
        }

        return $this->render('admin/catalog/offers/index.html.twig', [
            'offers' => $offerList,
            'stock' => $stock,
        ]);
    }
}