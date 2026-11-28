<?php

declare(strict_types=1);

namespace App\Service\Inventory;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Inventory\DigitalKeyStockCounter;

final class OfferAvailabilitySyncService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DigitalKeyStockCounter $stockCounter,
    ) {
    }

    public function syncOffer(Offer $offer): void
    {
        if ($offer->getAvailability() === OfferAvailability::INACTIVE) {
            return;
        }

        $available = $this->stockCounter->countAvailableForOffer($offer->getId());
        $offer->setAvailability($available > 0 ? OfferAvailability::IN_STOCK : OfferAvailability::OUT_OF_STOCK);
        $this->entityManager->flush();
    }

    public function syncAllOffers(): int
    {
        /** @var list<Offer> $offers */
        $offers = $this->entityManager->getRepository(Offer::class)->findAll();
        $updated = 0;
        foreach ($offers as $offer) {
            if ($offer->getAvailability() === OfferAvailability::INACTIVE) {
                continue;
            }
            $before = $offer->getAvailability();
            $this->syncOffer($offer);
            if ($before !== $offer->getAvailability()) {
                ++$updated;
            }
        }

        return $updated;
    }
}