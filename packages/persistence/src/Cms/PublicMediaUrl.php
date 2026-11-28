<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Cms;

/**
 * Builds browser-facing URLs for CMS media objects (R2 CDN or local {@see /media/} fallback).
 */
final class PublicMediaUrl
{
    public static function forStorageKey(string $storageKey, ?string $cdnPublicBase, string $fallbackPublicBaseUrl): string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $storageKey)));

        if ($cdnPublicBase !== null && $cdnPublicBase !== '') {
            return rtrim($cdnPublicBase, '/').'/'.$encoded;
        }

        $origin = rtrim($fallbackPublicBaseUrl, '/');
        if (str_ends_with($origin, '/media')) {
            $origin = substr($origin, 0, -\strlen('/media'));
        }

        return $origin.'/media/'.$encoded;
    }
}