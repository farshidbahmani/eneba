<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use App\Discovery\Application\StoredMediaUrlResolver;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Order\Cart;
use Marketplace\Persistence\Entity\Order\CartLine;

final class CartResponseFactory
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly InventoryKeyStockCounter $stockCounter,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
        private readonly OfferEffectiveAvailability $offerAvailability,
    ) {
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function build(Cart $cart): array
    {
        $lines = [];
        $subtotal = 0;

        foreach ($cart->getLines() as $line) {
            $wire = $this->lineToWire($line);
            if ($wire !== null) {
                $lines[] = $wire['line'];
                $subtotal += $wire['line']['lineTotalCents'];
            }
        }

        return [
            'lines' => $lines,
            'subtotalCents' => $subtotal,
        ];
    }

    /**
     * @return array{line: array<string, mixed>, effectiveQty: int}|null
     */
    private function lineToWire(CartLine $line): ?array
    {
        $offer = $this->entityManager->find(Offer::class, $line->getOfferId());
        if ($offer === null) {
            return null;
        }

        $product = $offer->getProduct();
        $stock = $this->stockCounter->countAvailableForOffer($offer->getId());
        $unitPrice = $offer->getPriceCents();

        $storedQty = $line->getQuantity();
        $effectiveQty = 0;
        if ($this->offerAvailability->isPurchasable($offer) && $stock > 0 && $storedQty > 0) {
            $effectiveQty = min($storedQty, $stock, 5);
        }

        $lineWire = [
            'offerId' => $offer->getId()->toRfc4122(),
            'productId' => $product->getId()->toRfc4122(),
            'productTitle' => $product->getTitle(),
            'thumbnailUrl' => $this->storedMediaUrls->resolve($product->getThumbnailUrl()),
            'sellerName' => $offer->getSellerName(),
            'quantity' => $storedQty,
            'unitPriceCents' => $unitPrice,
            'lineTotalCents' => $unitPrice * $effectiveQty,
        ];

        return ['line' => $lineWire, 'effectiveQty' => $effectiveQty];
    }
}