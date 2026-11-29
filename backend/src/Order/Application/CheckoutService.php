<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use App\Discovery\Application\StoredMediaUrlResolver;
use App\Identity\Application\BuyerAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\CheckoutReview;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Marketplace\Persistence\Entity\Order\OrderLine;
use Symfony\Component\Uid\Uuid;

final class CheckoutService
{
    private const REVIEW_TTL_MINUTES = 15;
    private const RESERVATION_TTL_MINUTES = 20;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly CartRepository $carts,
        private readonly CheckoutCartSnapshotBuilder $snapshotBuilder,
        private readonly InventoryReservationService $reservation,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly OfferEffectiveAvailability $offerAvailability,
    ) {
    }

    /**
     * @return array{reviewId: string, expiresAt: string, snapshotHash: string, lines: list<array<string, mixed>>, subtotalCents: int, totalCents: int}
     */
    public function createReview(): array
    {
        $buyer = $this->requireBuyer();
        $cart = $this->carts->resolveCurrent($buyer);
        $snapshot = $this->snapshotBuilder->build($cart);
        if ($snapshot['lines'] === []) {
            throw new CartValidationException('Cart is empty.');
        }

        $expiresAt = new \DateTimeImmutable(sprintf('+%d minutes', self::REVIEW_TTL_MINUTES));
        $payload = [
            'lines' => $snapshot['lines'],
            'subtotalCents' => $snapshot['subtotalCents'],
            'totalCents' => $snapshot['totalCents'],
        ];
        $payload['snapshotHash'] = $this->snapshotBuilder->snapshotHash($payload);

        $review = new CheckoutReview(Uuid::v4(), $buyer, $payload, $expiresAt);
        $this->entityManager->persist($review);
        $this->entityManager->flush();

        return $this->reviewToWire($review);
    }

    /**
     * @return array{orderId: string, status: string, totalCents: int}
     */
    public function commitReview(Uuid $reviewId): array
    {
        $buyer = $this->requireBuyer();
        $review = $this->entityManager->find(CheckoutReview::class, $reviewId);
        if ($review === null || !$review->getBuyer()->getId()->equals($buyer->getId())) {
            throw new CheckoutReviewException('missing');
        }

        if ($review->getConsumedAt() !== null) {
            throw new CheckoutReviewException('consumed');
        }

        $now = new \DateTimeImmutable();
        if ($review->getExpiresAt() <= $now) {
            throw new CheckoutReviewException('expired');
        }

        $pendingOrder = $this->findPendingPaymentOrder($buyer);
        if ($pendingOrder !== null) {
            throw new CheckoutReviewException(
                'pending_payment',
                [],
                $pendingOrder->getId()->toRfc4122(),
            );
        }

        $stored = $review->getPayload();
        $cart = $this->carts->resolveCurrent($buyer);
        $current = $this->snapshotBuilder->build($cart);
        $conflicts = $this->snapshotBuilder->diff($stored, $current);
        if ($conflicts !== []) {
            throw new CheckoutReviewException('drift', $conflicts);
        }

        $committedOrderId = null;
        $committedTotal = 0;
        $this->entityManager->beginTransaction();
        try {
            $orderId = Uuid::v4();
            $totalCents = (int) $stored['totalCents'];
            $committedOrderId = $orderId;
            $committedTotal = $totalCents;
            $order = new CommerceOrder(
                $orderId,
                $buyer,
                'pending_payment',
                'pending',
                'pending',
                $totalCents,
                $now,
            );
            $order->setReservationExpiresAt($now->modify(sprintf('+%d minutes', self::RESERVATION_TTL_MINUTES)));

            $reserveRows = [];
            foreach ($stored['lines'] as $line) {
                $offer = $this->entityManager->find(Offer::class, Uuid::fromString($line['offerId']));
                if ($offer === null || !$this->offerAvailability->isPurchasable($offer)) {
                    throw new CheckoutInventoryException('Offer unavailable at commit.');
                }

                $product = $offer->getProduct();
                $orderLine = new OrderLine(
                    Uuid::v4(),
                    $offer->getId(),
                    $product->getId(),
                    $product->getTitle(),
                    $product->getPlatform(),
                    $product->getRegion(),
                    $product->getGenre(),
                    $offer->getSellerName(),
                    $this->storedMediaUrls->resolve($product->getThumbnailUrl()),
                    (int) $line['quantity'],
                    (int) $line['unitPriceCents'],
                    (int) $line['lineTotalCents'],
                );
                $order->addLine($orderLine);
                $this->entityManager->persist($orderLine);

                $reserveRows[] = [
                    'offerId' => $line['offerId'],
                    'quantity' => (int) $line['quantity'],
                    'orderLine' => $orderLine,
                ];
            }

            $this->entityManager->persist($order);
            $this->reservation->reserve($order, $reserveRows);
            $review->consume($now);
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }

        return [
            'orderId' => $committedOrderId->toRfc4122(),
            'status' => 'pending_payment',
            'totalCents' => $committedTotal,
        ];
    }

    /**
     * @return array{reviewId: string, expiresAt: string, snapshotHash: string, lines: list<array<string, mixed>>, subtotalCents: int, totalCents: int}
     */
    private function reviewToWire(CheckoutReview $review): array
    {
        $payload = $review->getPayload();

        return [
            'reviewId' => $review->getId()->toRfc4122(),
            'expiresAt' => $review->getExpiresAt()->format(\DateTimeInterface::ATOM),
            'snapshotHash' => (string) ($payload['snapshotHash'] ?? ''),
            'lines' => $payload['lines'],
            'subtotalCents' => (int) $payload['subtotalCents'],
            'totalCents' => (int) $payload['totalCents'],
        ];
    }

    private function requireBuyer(): Buyer
    {
        $buyer = $this->authenticator->currentBuyer();
        if ($buyer === null) {
            throw new CheckoutAuthException();
        }

        return $buyer;
    }

    private function findPendingPaymentOrder(Buyer $buyer): ?CommerceOrder
    {
        $existing = $this->entityManager->getRepository(CommerceOrder::class)->findOneBy([
            'buyer' => $buyer,
            'status' => 'pending_payment',
        ]);

        return $existing instanceof CommerceOrder ? $existing : null;
    }
}