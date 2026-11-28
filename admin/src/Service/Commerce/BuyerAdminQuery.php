<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;

final class BuyerAdminQuery
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<Buyer>
     */
    public function listRecent(int $limit = 50): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('b')
            ->from(Buyer::class, 'b')
            ->orderBy('b.createdAt', 'DESC')
            ->setMaxResults(min(100, max(1, $limit)))
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(b.id)')
            ->from(Buyer::class, 'b')
            ->getQuery()
            ->getSingleScalarResult();
    }
}