<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Marketplace\Persistence\Inventory\DigitalKeyEncryption;

/** Matches `env(KEY_ENCRYPTION_SECRET)` default in `config/services.yaml` and `.env.test`. */
final class TestEncryption
{
    public static function digitalKeyEncryption(): DigitalKeyEncryption
    {
        $secret = $_ENV['KEY_ENCRYPTION_SECRET']
            ?? $_SERVER['KEY_ENCRYPTION_SECRET']
            ?? 'dev-key-encryption-secret-change-me';

        return new DigitalKeyEncryption($secret);
    }
}