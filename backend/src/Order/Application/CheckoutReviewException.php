<?php

declare(strict_types=1);

namespace App\Order\Application;

final class CheckoutReviewException extends \RuntimeException
{
    /**
     * @param list<array<string, mixed>> $conflicts
     */
    public function __construct(
        string $code,
        private readonly array $conflicts = [],
    ) {
        parent::__construct($code);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function conflicts(): array
    {
        return $this->conflicts;
    }
}