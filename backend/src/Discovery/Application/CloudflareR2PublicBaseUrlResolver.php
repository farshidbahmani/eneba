<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\CloudflareR2PublicUrlReader;
use Marketplace\Persistence\Cms\SettingDefaults;
use Marketplace\Persistence\Entity\Cms\Setting;

/**
 * Public CDN base URL from admin Cloudflare R2 settings (no credentials required).
 */
final class CloudflareR2PublicBaseUrlResolver implements PublicCdnBaseUrlResolverInterface
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function resolve(): ?string
    {
        $setting = $this->entityManager->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_CLOUDFLARE_R2]);
        if (!$setting instanceof Setting) {
            return null;
        }

        return CloudflareR2PublicUrlReader::publicBaseUrl($setting->getValue());
    }
}