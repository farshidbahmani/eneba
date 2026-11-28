<?php

declare(strict_types=1);

namespace App\Order\Application;

use App\Catalog\Application\OfferEffectiveAvailability;
use App\Identity\Application\BuyerAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Order\CartLine;
use Symfony\Component\Uid\Uuid;

final class CartService
{
    private const MAX_QTY = 5;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CartRepository $carts,
        private readonly CartResponseFactory $responseFactory,
        private readonly InventoryKeyStockCounter $stockCounter,
        private readonly OfferEffectiveAvailability $offerAvailability,
        private readonly BuyerAuthenticator $authenticator,
    ) {
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function getCurrent(): array
    {
        $cart = $this->carts->resolveCurrent($this->authenticator->currentBuyer());

        return $this->responseFactory->build($cart);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function addLine(Uuid $offerId, int $quantity): array
    {
        $this->assertQuantityRange($quantity);

        $offer = $this->loadPurchasableOffer($offerId);
        $stock = $this->stockCounter->countAvailableForOffer($offerId);
        $cart = $this->carts->resolveCurrent($this->authenticator->currentBuyer());

        $existing = $cart->findLineByOfferId($offerId);
        $requested = $quantity + ($existing?->getQuantity() ?? 0);
        $this->assertWithinStock($requested, $stock);

        if ($existing !== null) {
            $existing->setQuantity($requested);
        } else {
            $cart->addLine(new CartLine($cart, $offerId, $quantity));
        }

        $this->entityManager->flush();

        return $this->responseFactory->build($cart);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function updateLine(Uuid $offerId, int $quantity): array
    {
        $this->assertQuantityRange($quantity);

        $cart = $this->carts->resolveCurrent($this->authenticator->currentBuyer());
        $line = $cart->findLineByOfferId($offerId);
        if ($line === null) {
            throw new CartValidationException('Cart line not found.');
        }

        $this->loadPurchasableOffer($offerId);
        $stock = $this->stockCounter->countAvailableForOffer($offerId);
        $this->assertWithinStock($quantity, $stock);

        $line->setQuantity($quantity);
        $this->entityManager->flush();

        return $this->responseFactory->build($cart);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function removeLine(Uuid $offerId): array
    {
        $cart = $this->carts->resolveCurrent($this->authenticator->currentBuyer());
        $line = $cart->findLineByOfferId($offerId);
        if ($line === null) {
            throw new CartValidationException('Cart line not found.');
        }

        $cart->removeLine($line);
        $this->entityManager->remove($line);
        $this->entityManager->flush();

        return $this->responseFactory->build($cart);
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int}
     */
    public function clear(): array
    {
        $cart = $this->carts->resolveCurrent($this->authenticator->currentBuyer());
        foreach ($cart->getLines()->toArray() as $line) {
            $cart->removeLine($line);
            $this->entityManager->remove($line);
        }
        $this->entityManager->flush();

        return $this->responseFactory->build($cart);
    }

    private function loadPurchasableOffer(Uuid $offerId): Offer
    {
        $offer = $this->entityManager->find(Offer::class, $offerId);
        if ($offer === null) {
            throw new CartValidationException('Offer not found.');
        }
        if (!$this->offerAvailability->isPurchasable($offer)) {
            throw new CartValidationException('Offer is not available for purchase.');
        }

        return $offer;
    }

    private function assertQuantityRange(int $quantity): void
    {
        if ($quantity < 1 || $quantity > self::MAX_QTY) {
            throw new CartValidationException('Quantity must be between 1 and 5.');
        }
    }

    private function assertWithinStock(int $requested, int $stock): void
    {
        $maxAllowed = min(self::MAX_QTY, $stock);
        if ($requested > $maxAllowed) {
            throw new CartValidationException(
                sprintf('Requested quantity exceeds available stock (%d).', $stock),
                $stock,
            );
        }
    }
}