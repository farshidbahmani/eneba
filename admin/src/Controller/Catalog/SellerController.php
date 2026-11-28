<?php

declare(strict_types=1);

namespace App\Controller\Catalog;

use App\Repository\Catalog\OfferRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/catalog/sellers')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class SellerController extends AbstractController
{
    public function __construct(
        private readonly OfferRepository $offers,
    ) {
    }

    #[Route('', name: 'admin_catalog_sellers_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/catalog/sellers/index.html.twig', [
            'sellers' => $this->offers->summarizeBySellerName(),
        ]);
    }
}