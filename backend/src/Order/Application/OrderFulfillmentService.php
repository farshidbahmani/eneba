<?php

declare(strict_types=1);

namespace App\Order\Application;

use Marketplace\Persistence\Inventory\DigitalKeyEncryption;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Entity\Order\CommerceOrder;

final class OrderFulfillmentService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InventoryReservationService $reservation,
        private readonly DigitalKeyEncryption $keyEncryption,
        private readonly CartFulfillmentCleanupService $cartCleanup,
    ) {
    }

    public function allocateOnPaymentSuccess(CommerceOrder $order): void
    {
        $orderId = $order->getId();
        $this->entityManager->wrapInTransaction(function () use ($orderId): void {
            /** @var CommerceOrder|null $locked */
            $locked = $this->entityManager->find(CommerceOrder::class, $orderId, LockMode::PESSIMISTIC_WRITE);
            if ($locked === null) {
                return;
            }

            if (\in_array($locked->getStatus(), ['fulfilled', 'inventory_conflict'], true)) {
                return;
            }

            if (\in_array($locked->getStatus(), ['cancelled', 'expired'], true)) {
                $this->markLatePaidInventoryConflict($locked);

                return;
            }

            $this->allocateReservedKeysOnLockedOrder($locked);
        });
    }

    public function releaseOnPaymentFailure(CommerceOrder $order, string $orderStatus, string $paymentStatus): void
    {
        $orderId = $order->getId();
        $this->entityManager->wrapInTransaction(function () use ($orderId, $orderStatus, $paymentStatus): void {
            /** @var CommerceOrder|null $locked */
            $locked = $this->entityManager->find(CommerceOrder::class, $orderId, LockMode::PESSIMISTIC_WRITE);
            if ($locked === null) {
                return;
            }

            if ($locked->getStatus() === 'fulfilled') {
                return;
            }

            if (\in_array($locked->getPaymentStatus(), ['succeeded', 'paid'], true)) {
                return;
            }

            if (\in_array($locked->getStatus(), ['fulfilled', 'expired', 'cancelled'], true)) {
                return;
            }

            $this->reservation->releaseForOrder($locked);
            $locked->setStatus($orderStatus);
            $locked->setPaymentStatus($paymentStatus);
            $locked->setFulfillmentStatus('not_applicable');
            $this->entityManager->flush();
        });
    }

    private function allocateReservedKeysOnLockedOrder(CommerceOrder $order): void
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

        $required = 0;
        foreach ($order->getLines() as $line) {
            $required += $line->getQuantity();
        }

        if (\count($keys) < $required) {
            $order->setStatus('fulfillment_failed');
            $order->setPaymentStatus('succeeded');
            $order->setFulfillmentStatus('failed');
            $this->entityManager->flush();

            return;
        }

        foreach ($keys as $key) {
            $key->setState(DigitalKey::STATE_ALLOCATED);
        }

        $order->setStatus('fulfilled');
        $order->setPaymentStatus('succeeded');
        $order->setFulfillmentStatus('fulfilled');
        $this->entityManager->flush();
        $this->cartCleanup->subtractFulfilledOrderLines($order);
    }

    private function markLatePaidInventoryConflict(CommerceOrder $order): void
    {
        $order->setStatus('inventory_conflict');
        $order->setPaymentStatus('succeeded');
        $order->setFulfillmentStatus('failed');
        $this->entityManager->flush();
    }

    /**
     * @return list<string>
     */
    public function decryptKeysForLine(CommerceOrder $order, string $orderLineId): array
    {
        if ($order->getStatus() !== 'fulfilled') {
            return [];
        }

        /** @var list<DigitalKey> $keys */
        $keys = $this->entityManager->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->innerJoin('k.orderLine', 'l')
            ->where('l.id = :lineId')
            ->andWhere('k.state = :state')
            ->setParameter('lineId', $orderLineId)
            ->setParameter('state', DigitalKey::STATE_ALLOCATED)
            ->getQuery()
            ->getResult();

        $plaintexts = [];
        foreach ($keys as $key) {
            $plaintexts[] = $this->keyEncryption->decrypt(
                $key->getCiphertext(),
                $key->getNonce(),
                $key->getKeyVersion(),
            );
        }

        return $plaintexts;
    }
}