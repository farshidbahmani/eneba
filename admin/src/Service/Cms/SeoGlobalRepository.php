<?php

declare(strict_types=1);

namespace App\Service\Cms;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\SeoGlobal;
use Symfony\Component\Uid\Uuid;

final class SeoGlobalRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function getSingleton(): SeoGlobal
    {
        $seo = $this->entityManager->find(SeoGlobal::class, Uuid::fromString(SeoGlobal::SINGLETON_ID));
        if ($seo instanceof SeoGlobal) {
            return $seo;
        }

        $seo = new SeoGlobal(Uuid::fromString(SeoGlobal::SINGLETON_ID));
        $this->entityManager->persist($seo);
        $this->entityManager->flush();

        return $seo;
    }
}