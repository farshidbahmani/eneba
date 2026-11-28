<?php

declare(strict_types=1);

namespace App\Service\Cms;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\SiteSettings;
use Symfony\Component\Uid\Uuid;

final class SiteSettingsRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getSingleton(): SiteSettings
    {
        $settings = $this->entityManager->find(SiteSettings::class, Uuid::fromString(SiteSettings::SINGLETON_ID));
        if ($settings instanceof SiteSettings) {
            return $settings;
        }

        $settings = new SiteSettings(Uuid::fromString(SiteSettings::SINGLETON_ID));
        $this->entityManager->persist($settings);
        $this->entityManager->flush();

        return $settings;
    }
}