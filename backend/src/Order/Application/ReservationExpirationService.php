<?php

declare(strict_types=1);

namespace App\Order\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class ReservationExpirationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly OrderFulfillmentService $fulfillment,
    ) {
    }

    /**
     * Expire at most $batchSize pending-payment orders past reservation_expires_at.
     */
    public function expireDueReservations(int $batchSize = 50): int
    {
        $now = new \DateTimeImmutable();
        $ids = $this->findExpiredOrderIds($now, $batchSize);
        $expired = 0;

        foreach ($ids as $id) {
            if ($this->expireOrderIfDue(Uuid::fromString($id))) {
                ++$expired;
            }
        }

        return $expired;
    }

    public function expireOrderIfDue(Uuid $orderId): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($orderId): bool {
            /** @var CommerceOrder|null $order */
            $order = $this->entityManager->find(CommerceOrder::class, $orderId, lockMode: \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
            if ($order === null) {
                return false;
            }

            if ($order->getStatus() !== 'pending_payment') {
                return false;
            }

            $expiresAt = $order->getReservationExpiresAt();
            if ($expiresAt === null || $expiresAt > new \DateTimeImmutable()) {
                return false;
            }

            if (\in_array($order->getPaymentStatus(), ['succeeded', 'paid'], true)) {
                return false;
            }

            $this->fulfillment->releaseOnPaymentFailure($order, 'expired', 'expired');

            return true;
        });
    }

    /**
     * @return list<string>
     */
    private function findExpiredOrderIds(\DateTimeImmutable $now, int $limit): array
    {
        /** @var list<array{id: string}> $rows */
        $rows = $this->entityManager->createQueryBuilder()
            ->select('o.id')
            ->from(CommerceOrder::class, 'o')
            ->where('o.status = :status')
            ->andWhere('o.reservationExpiresAt IS NOT NULL')
            ->andWhere('o.reservationExpiresAt <= :now')
            ->setParameter('status', 'pending_payment')
            ->setParameter('now', $now)
            ->orderBy('o.reservationExpiresAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): string => (string) $row['id'], $rows);
    }
}