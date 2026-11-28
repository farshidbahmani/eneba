<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\StorefrontShellCacheMeta;
use Symfony\Component\Uid\Uuid;

final class StorefrontShellCacheMetaRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function currentRevision(): int
    {
        $meta = $this->entityManager->find(
            StorefrontShellCacheMeta::class,
            Uuid::fromString(StorefrontShellCacheMeta::SINGLETON_ID),
        );

        return $meta instanceof StorefrontShellCacheMeta ? $meta->getRevision() : 1;
    }
}