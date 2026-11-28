<?php

declare(strict_types=1);

namespace App\Order\Application;

use Marketplace\Persistence\Inventory\DigitalKeyStockCounter;
use Symfony\Component\Uid\Uuid;

/** @deprecated use DigitalKeyStockCounter directly — thin adapter for existing injections */
final class InventoryKeyStockCounter
{
    public function __construct(
        private readonly DigitalKeyStockCounter $counter,
    ) {
    }

    public function countAvailableForOffer(Uuid $offerId): int
    {
        return $this->counter->countAvailableForOffer($offerId);
    }
}