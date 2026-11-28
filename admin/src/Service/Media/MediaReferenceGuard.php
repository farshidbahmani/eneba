<?php

declare(strict_types=1);

namespace App\Service\Media;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Marketplace\Persistence\Entity\Cms\SeoGlobal;
use Marketplace\Persistence\Entity\Cms\SiteSettings;

final class MediaReferenceGuard
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function canDelete(MediaAsset $asset): bool
    {
        return $this->referenceReasons($asset) === [];
    }

    /** @return list<string> */
    public function referenceReasons(MediaAsset $asset): array
    {
        $reasons = [];
        $id = $asset->getId();

        $site = $this->entityManager->getRepository(SiteSettings::class)->find(SiteSettings::SINGLETON_ID);
        if ($site instanceof SiteSettings) {
            if ($site->getLogo()?->getId()->equals($id)) {
                $reasons[] = 'Website logo';
            }
            if ($site->getFavicon()?->getId()->equals($id)) {
                $reasons[] = 'Website favicon';
            }
        }

        $seo = $this->entityManager->getRepository(SeoGlobal::class)->find(SeoGlobal::SINGLETON_ID);
        if ($seo instanceof SeoGlobal && $seo->getOgImage()?->getId()->equals($id)) {
            $reasons[] = 'Global Open Graph image';
        }

        return $reasons;
    }
}