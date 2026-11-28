<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Identity\Application\BuyerAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Component\Uid\Uuid;

final class OrderQueryService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BuyerAuthenticator $authenticator,
        private readonly OrderFulfillmentService $fulfillment,
    ) {
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, limit: int, offset: int}
     */
    public function listForBuyer(int $limit, int $offset): array
    {
        $buyer = $this->requireBuyer();
        $limit = min(max($limit, 1), 20);
        $offset = max($offset, 0);

        $qb = $this->entityManager->createQueryBuilder()
            ->select('o')
            ->from(CommerceOrder::class, 'o')
            ->where('o.buyer = :buyer')
            ->setParameter('buyer', $buyer)
            ->orderBy('o.placedAt', 'DESC')
            ->addOrderBy('o.id', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb);
        $items = [];
        foreach ($paginator as $order) {
            \assert($order instanceof CommerceOrder);
            $items[] = [
                'orderId' => $order->getId()->toRfc4122(),
                'placedAt' => $order->getPlacedAt()->format(\DateTimeInterface::ATOM),
                'status' => $order->getStatus(),
                'totalCents' => $order->getTotalCents(),
                'lineCount' => $order->getLines()->count(),
            ];
        }

        return [
            'items' => $items,
            'total' => \count($paginator),
            'limit' => $limit,
            'offset' => $offset,
        ];
    }

    /**
     * @return array{order: array<string, mixed>, lines: list<array<string, mixed>>}
     */
    public function detail(Uuid $orderId): array
    {
        $buyer = $this->requireBuyer();
        $order = $this->entityManager->find(CommerceOrder::class, $orderId);
        if ($order === null || !$order->getBuyer()->getId()->equals($buyer->getId())) {
            throw new OrderNotFoundException();
        }

        $lines = [];
        foreach ($order->getLines() as $line) {
            $row = [
                'orderLineId' => $line->getId()->toRfc4122(),
                'productId' => $line->getProductId()->toRfc4122(),
                'productTitle' => $line->getProductTitle(),
                'platform' => $line->getPlatform(),
                'region' => $line->getRegion(),
                'genre' => $line->getGenre(),
                'sellerName' => $line->getSellerName(),
                'offerId' => $line->getOfferId()->toRfc4122(),
                'thumbnailUrl' => $line->getThumbnailUrl(),
                'quantity' => $line->getQuantity(),
                'unitPriceCents' => $line->getUnitPriceCents(),
                'lineTotalCents' => $line->getLineTotalCents(),
            ];

            if ($order->getStatus() === 'fulfilled') {
                $row['keys'] = $this->fulfillment->decryptKeysForLine($order, $line->getId()->toRfc4122());
            }

            $lines[] = $row;
        }

        return [
            'order' => [
                'orderId' => $order->getId()->toRfc4122(),
                'placedAt' => $order->getPlacedAt()->format(\DateTimeInterface::ATOM),
                'status' => $order->getStatus(),
                'totalCents' => $order->getTotalCents(),
                'paymentStatus' => $order->getPaymentStatus(),
                'fulfillmentStatus' => $order->getFulfillmentStatus(),
            ],
            'lines' => $lines,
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
}