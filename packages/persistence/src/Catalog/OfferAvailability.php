<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Catalog;

/** ADR-0125 PDP offer availability. */
final class OfferAvailability
{
    public const IN_STOCK = 'in_stock';
    public const OUT_OF_STOCK = 'out_of_stock';
    public const INACTIVE = 'inactive';

    /** @var list<string> */
    public const ALL = [
        self::IN_STOCK,
        self::OUT_OF_STOCK,
        self::INACTIVE,
    ];

    public static function isValid(string $value): bool
    {
        return \in_array($value, self::ALL, true);
    }

    private function __construct()
    {
    }
}