<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class OrderAdminQuery
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<CommerceOrder>
     */
    public function listRecent(int $limit = 50, int $offset = 0): array
    {
        return $this->entityManager->createQueryBuilder()
            ->select('o', 'b')
            ->from(CommerceOrder::class, 'o')
            ->innerJoin('o.buyer', 'b')
            ->orderBy('o.placedAt', 'DESC')
            ->setFirstResult(max(0, $offset))
            ->setMaxResults(min(100, max(1, $limit)))
            ->getQuery()
            ->getResult();
    }

    public function countAll(): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(o.id)')
            ->from(CommerceOrder::class, 'o')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findById(Uuid $id): ?CommerceOrder
    {
        return $this->entityManager->find(CommerceOrder::class, $id);
    }
}