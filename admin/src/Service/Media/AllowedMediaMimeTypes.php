<?php

declare(strict_types=1);

namespace App\Service\Media;

final class AllowedMediaMimeTypes
{
    /** @var list<string> */
    private const EXTRA = [
        'application/pdf',
        'application/zip',
        'application/json',
        'text/plain',
    ];

    public static function allows(string $mime): bool
    {
        if ($mime === '') {
            return false;
        }

        if (in_array($mime, self::EXTRA, true)) {
            return true;
        }

        return str_starts_with($mime, 'image/')
            || str_starts_with($mime, 'video/')
            || str_starts_with($mime, 'audio/');
    }
}