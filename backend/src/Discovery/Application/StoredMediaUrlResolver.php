<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Cms\PublicMediaUrl;

/**
 * Rewrites legacy or seed absolute URLs to the configured public CDN when possible.
 */
final class StoredMediaUrlResolver
{
    private const SEED_MEDIA_HOST = 'media.example.test';

    public function __construct(
        private readonly PublicCdnBaseUrlResolverInterface $cdnPublicBase,
        private readonly string $fallbackPublicBaseUrl,
    ) {
    }

    public function resolve(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        $cdn = $this->cdnPublicBase->resolve();
        if ($cdn === null || $cdn === '') {
            return $url;
        }

        $cdn = rtrim($cdn, '/');

        if ($url === $cdn || str_starts_with($url, $cdn.'/')) {
            return $url;
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            $parts = parse_url($url);
            if ($parts === false) {
                return $url;
            }

            $host = $parts['host'] ?? '';
            $path = $parts['path'] ?? '';

            if ($host === self::SEED_MEDIA_HOST) {
                $relative = ltrim($path, '/');

                return $relative === '' ? $cdn : $cdn.'/'.$relative;
            }

            $fallbackHost = parse_url(rtrim($this->fallbackPublicBaseUrl, '/'), PHP_URL_HOST);
            if (
                \is_string($fallbackHost)
                && $host === $fallbackHost
                && str_starts_with($path, '/media/')
            ) {
                $storageKey = rawurldecode(substr($path, \strlen('/media/')));

                return PublicMediaUrl::forStorageKey($storageKey, $cdn, $this->fallbackPublicBaseUrl);
            }
        }

        if (!str_contains($url, '://')) {
            return $cdn.'/'.ltrim($url, '/');
        }

        return $url;
    }
}