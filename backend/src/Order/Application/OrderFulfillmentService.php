<?php

declare(strict_types=1);

namespace App\Order\Application;

use Marketplace\Persistence\Inventory\DigitalKeyEncryption;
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
        if ($order->getStatus() === 'fulfilled') {
            return;
        }

        if ($order->getStatus() === 'expired') {
            $order->setStatus('inventory_conflict');
            $order->setPaymentStatus('succeeded');
            $order->setFulfillmentStatus('failed');
            $this->entityManager->flush();

            return;
        }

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

    public function releaseOnPaymentFailure(CommerceOrder $order, string $orderStatus, string $paymentStatus): void
    {
        if (\in_array($order->getStatus(), ['fulfilled', 'expired', 'cancelled'], true)) {
            return;
        }

        $this->reservation->releaseForOrder($order);
        $order->setStatus($orderStatus);
        $order->setPaymentStatus($paymentStatus);
        $order->setFulfillmentStatus('not_applicable');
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