<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Caches {@see StorefrontShellProvider} payloads keyed by admin-maintained revision counter.
 */
final class CachedStorefrontShellProvider
{
    private const CACHE_PREFIX = 'storefront.shell.';

    public function __construct(
        private readonly StorefrontShellProvider $inner,
        private readonly StorefrontShellCacheMetaRepository $meta,
        #[Autowire(service: 'cache.storefront_shell')]
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{navigation: list<array<string, mixed>>, footer: list<array<string, mixed>>}
     */
    public function getShell(): array
    {
        $revision = $this->meta->currentRevision();
        $key = self::CACHE_PREFIX.$revision;

        return $this->cache->get($key, function (ItemInterface $item): array {
            $item->expiresAfter(86400);

            return $this->inner->getShell();
        });
    }

    public function etagRevision(): int
    {
        return $this->meta->currentRevision();
    }
}