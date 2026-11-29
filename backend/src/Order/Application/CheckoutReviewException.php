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
        private readonly ?string $pendingOrderId = null,
    ) {
        parent::__construct($code);
    }

    public function pendingOrderId(): ?string
    {
        return $this->pendingOrderId;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function conflicts(): array
    {
        return $this->conflicts;
    }
}