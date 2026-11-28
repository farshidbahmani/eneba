<?php

declare(strict_types=1);

namespace App\Service\Cms;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\SettingDefaults;
use Marketplace\Persistence\Entity\Cms\Setting;

final class SettingRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getOrCreateByKey(string $key): Setting
    {
        $setting = $this->entityManager->getRepository(Setting::class)->findOneBy(['key' => $key]);
        if ($setting instanceof Setting) {
            return $setting;
        }

        $defaults = SettingDefaults::allByKey();
        if (!isset($defaults[$key])) {
            throw new \InvalidArgumentException(sprintf('Unknown setting key "%s".', $key));
        }

        $setting = new Setting(Setting::idForKey($key), $key, $defaults[$key]);
        $this->entityManager->persist($setting);
        $this->entityManager->flush();

        return $setting;
    }
}