<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Marketplace\Persistence\Inventory\DigitalKeyEncryption;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Always resolves the same {@see DigitalKeyEncryption} instance as the Symfony app under test.
 */
final class TestEncryption
{
    public static function digitalKeyEncryption(KernelInterface $kernel): DigitalKeyEncryption
    {
        $encryption = $kernel->getContainer()->get(DigitalKeyEncryption::class);
        \assert($encryption instanceof DigitalKeyEncryption);

        return $encryption;
    }
}