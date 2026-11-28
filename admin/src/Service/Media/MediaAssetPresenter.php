<?php

declare(strict_types=1);

namespace App\Service\Media;

use Marketplace\Persistence\Entity\Cms\MediaAsset;

final class MediaAssetPresenter
{
    public function __construct(
        private readonly MediaPublicUrlBuilder $urlBuilder,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(MediaAsset $asset): array
    {
        $publicUrl = $this->urlBuilder->url($asset);

        return [
            'id' => $asset->getId()->toRfc4122(),
            'filename' => $asset->getOriginalFilename(),
            'mimeType' => $asset->getMimeType(),
            'sizeBytes' => $asset->getSizeBytes(),
            'width' => $asset->getWidth(),
            'height' => $asset->getHeight(),
            'altText' => $asset->getAltText(),
            'storageKey' => $asset->getStorageKey(),
            'publicUrl' => $publicUrl,
            'isImage' => str_starts_with($asset->getMimeType(), 'image/'),
            'createdAt' => $asset->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}