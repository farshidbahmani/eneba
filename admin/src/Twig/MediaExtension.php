<?php

declare(strict_types=1);

namespace App\Twig;

use App\Service\Media\MediaPublicUrlBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Component\Uid\Uuid;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class MediaExtension extends AbstractExtension
{
    public function __construct(
        private readonly MediaPublicUrlBuilder $urlBuilder,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('media_asset_url', $this->mediaAssetUrl(...)),
            new TwigFunction('media_asset_resolve', $this->resolveAsset(...)),
        ];
    }

    public function mediaAssetUrl(MediaAsset|string|null $asset): ?string
    {
        $resolved = $this->resolveAsset($asset);

        return $this->urlBuilder->url($resolved);
    }

    public function resolveAsset(MediaAsset|string|null $value): ?MediaAsset
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof MediaAsset) {
            return $value;
        }

        if (!\is_string($value) || !Uuid::isValid($value)) {
            return null;
        }

        $asset = $this->entityManager->find(MediaAsset::class, Uuid::fromString($value));

        return $asset instanceof MediaAsset ? $asset : null;
    }
}