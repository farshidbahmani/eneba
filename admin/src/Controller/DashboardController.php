<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Service\Commerce\OrderAdminQuery;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\HomepageSection;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DashboardController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderAdminQuery $orders,
    ) {
    }

    #[Route('/', name: 'admin_home', methods: ['GET'])]
    public function home(): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('admin_dashboard');
        }

        return $this->redirectToRoute('admin_login');
    }

    #[Route('/dashboard', name: 'admin_dashboard', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function index(): Response
    {
        $navigationCount = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(n.id)')
            ->from(NavigationItem::class, 'n')
            ->getQuery()
            ->getSingleScalarResult();

        $footerColumnCount = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(FooterColumn::class, 'c')
            ->getQuery()
            ->getSingleScalarResult();

        $homepageSectionCount = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(s.id)')
            ->from(HomepageSection::class, 's')
            ->getQuery()
            ->getSingleScalarResult();

        $stats = [
            'navigation' => $navigationCount,
            'footer_columns' => $footerColumnCount,
            'homepage_sections' => $homepageSectionCount,
        ];
        if ($this->isGranted('ROLE_ADMIN')) {
            $stats['orders'] = $this->orders->countAll();
        }

        return $this->render('admin/dashboard.html.twig', ['stats' => $stats]);
    }
}