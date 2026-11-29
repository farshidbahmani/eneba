<?php

declare(strict_types=1);

namespace App\Order\Application;

final class OrderCancellationNotAllowedException extends \RuntimeException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}