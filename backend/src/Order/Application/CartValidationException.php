<?php

declare(strict_types=1);

namespace App\Order\Application;

final class CartValidationException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $availableStock = null,
    ) {
        parent::__construct($message);
    }
}