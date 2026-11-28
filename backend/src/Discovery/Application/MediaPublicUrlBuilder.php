<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Cms\PublicMediaUrl;
use Marketplace\Persistence\Entity\Cms\MediaAsset;

final class MediaPublicUrlBuilder
{
    public function __construct(
        private readonly PublicCdnBaseUrlResolverInterface $cdnPublicBase,
        private readonly string $fallbackPublicBaseUrl,
    ) {
    }

    public function urlForStorageKey(string $storageKey): string
    {
        return PublicMediaUrl::forStorageKey(
            $storageKey,
            $this->cdnPublicBase->resolve(),
            $this->fallbackPublicBaseUrl,
        );
    }

    public function url(?MediaAsset $asset): ?string
    {
        if (!$asset instanceof MediaAsset) {
            return null;
        }

        return $this->urlForStorageKey($asset->getStorageKey());
    }
}