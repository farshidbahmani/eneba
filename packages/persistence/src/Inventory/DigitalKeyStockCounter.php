<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Inventory;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Symfony\Component\Uid\Uuid;

final class DigitalKeyStockCounter
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function countAvailableForOffer(Uuid $offerId): int
    {
        return $this->countByState($offerId, DigitalKey::STATE_AVAILABLE);
    }

    public function countByState(Uuid $offerId, string $state): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(k.id)')
            ->from(DigitalKey::class, 'k')
            ->where('k.offerId = :offerId')
            ->andWhere('k.state = :state')
            ->setParameter('offerId', $offerId, 'uuid')
            ->setParameter('state', $state)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array{available: int, reserved: int, allocated: int}
     */
    public function summaryForOffer(Uuid $offerId): array
    {
        return [
            'available' => $this->countByState($offerId, DigitalKey::STATE_AVAILABLE),
            'reserved' => $this->countByState($offerId, DigitalKey::STATE_RESERVED),
            'allocated' => $this->countByState($offerId, DigitalKey::STATE_ALLOCATED),
        ];
    }
}