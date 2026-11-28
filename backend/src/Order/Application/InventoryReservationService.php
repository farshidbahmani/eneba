<?php

declare(strict_types=1);

namespace App\Order\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Marketplace\Persistence\Entity\Order\OrderLine;
use Symfony\Component\Uid\Uuid;

final class InventoryReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<array{offerId: string, quantity: int, orderLine: OrderLine}> $lines
     */
    public function reserve(CommerceOrder $order, array $lines): void
    {
        foreach ($lines as $row) {
            $offerId = Uuid::fromString($row['offerId']);
            $needed = $row['quantity'];

            /** @var list<DigitalKey> $keys */
            $keys = $this->entityManager->createQueryBuilder()
                ->select('k')
                ->from(DigitalKey::class, 'k')
                ->where('k.offerId = :offerId')
                ->andWhere('k.state = :state')
                ->setParameter('offerId', $offerId, 'uuid')
                ->setParameter('state', DigitalKey::STATE_AVAILABLE)
                ->orderBy('k.id', 'ASC')
                ->setMaxResults($needed)
                ->getQuery()
                ->setLockMode(\Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE)
                ->getResult();

            if (\count($keys) < $needed) {
                throw new CheckoutInventoryException(sprintf('Insufficient stock for offer %s.', $offerId->toRfc4122()));
            }

            foreach ($keys as $key) {
                $key->setState(DigitalKey::STATE_RESERVED);
                $key->setReservedOrder($order);
                $key->setOrderLine($row['orderLine']);
            }
        }
    }

    public function releaseForOrder(CommerceOrder $order): void
    {
        /** @var list<DigitalKey> $keys */
        $keys = $this->entityManager->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->where('k.reservedOrder = :order')
            ->andWhere('k.state = :state')
            ->setParameter('order', $order)
            ->setParameter('state', DigitalKey::STATE_RESERVED)
            ->getQuery()
            ->getResult();

        foreach ($keys as $key) {
            $key->setState(DigitalKey::STATE_AVAILABLE);
            $key->setReservedOrder(null);
            $key->setOrderLine(null);
        }
    }
}