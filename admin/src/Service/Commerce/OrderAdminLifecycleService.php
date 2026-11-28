<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use App\Service\Inventory\OfferAvailabilitySyncService;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class OrderAdminLifecycleService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OfferAvailabilitySyncService $offerAvailability,
    ) {
    }

    public function cancel(CommerceOrder $order): void
    {
        if ($order->getStatus() === 'cancelled') {
            throw new OrderAdminLifecycleException('Order is already cancelled.');
        }

        if ($order->getStatus() === 'fulfilled') {
            throw new OrderAdminLifecycleException(
                'Fulfilled orders cannot be cancelled. Use Remove only if you intend to purge the record and return keys to stock.',
            );
        }

        $offerIds = $this->releaseReservedKeysForOrder($order);
        $order->setStatus('cancelled');
        $order->setPaymentStatus('cancelled');
        $order->setFulfillmentStatus('not_applicable');
        $order->setReservationExpiresAt(null);
        $this->entityManager->flush();
        $this->syncOffers($offerIds);
    }

    public function remove(CommerceOrder $order): void
    {
        $offerIds = $this->releaseAllKeysForOrder($order);
        $this->entityManager->remove($order);
        $this->entityManager->flush();
        $this->syncOffers($offerIds);
    }

    /**
     * @return list<Uuid>
     */
    private function releaseReservedKeysForOrder(CommerceOrder $order): array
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

        return $this->markKeysAvailable($keys);
    }

    /**
     * @return list<Uuid>
     */
    private function releaseAllKeysForOrder(CommerceOrder $order): array
    {
        /** @var list<DigitalKey> $keys */
        $keys = $this->entityManager->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->leftJoin('k.orderLine', 'l')
            ->where('k.reservedOrder = :order OR l.order = :order')
            ->andWhere('k.state IN (:states)')
            ->setParameter('order', $order)
            ->setParameter('states', [DigitalKey::STATE_RESERVED, DigitalKey::STATE_ALLOCATED])
            ->getQuery()
            ->getResult();

        return $this->markKeysAvailable($keys);
    }

    /**
     * @param list<DigitalKey> $keys
     *
     * @return list<Uuid>
     */
    private function markKeysAvailable(array $keys): array
    {
        $offerIds = [];
        foreach ($keys as $key) {
            $offerIds[$key->getOfferId()->toRfc4122()] = $key->getOfferId();
            $key->setState(DigitalKey::STATE_AVAILABLE);
            $key->setReservedOrder(null);
            $key->setOrderLine(null);
        }

        return array_values($offerIds);
    }

    /**
     * @param list<Uuid> $offerIds
     */
    private function syncOffers(array $offerIds): void
    {
        foreach ($offerIds as $offerId) {
            $offer = $this->entityManager->find(Offer::class, $offerId);
            if ($offer !== null) {
                $this->offerAvailability->syncOffer($offer);
            }
        }
    }
}