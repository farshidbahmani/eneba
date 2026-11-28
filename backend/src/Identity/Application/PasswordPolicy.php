<?php

declare(strict_types=1);

namespace App\Identity\Application;

final class PasswordPolicy
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 72;

    public function validate(string $password): ?string
    {
        $length = mb_strlen($password);
        if ($length < self::MIN_LENGTH) {
            return 'Password must be at least 12 characters.';
        }
        if ($length > self::MAX_LENGTH) {
            return 'Password must be at most 72 characters.';
        }

        return null;
    }
}