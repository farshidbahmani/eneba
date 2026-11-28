<?php

declare(strict_types=1);

namespace App\Controller\Commerce;

use App\Service\Commerce\BuyerAdminQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/commerce/buyers')]
#[IsGranted('ROLE_ADMIN')]
final class BuyerController extends AbstractController
{
    public function __construct(
        private readonly BuyerAdminQuery $buyers,
    ) {
    }

    #[Route('', name: 'admin_commerce_buyers_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/commerce/buyers/index.html.twig', [
            'buyers' => $this->buyers->listRecent(),
            'total' => $this->buyers->countAll(),
        ]);
    }
}