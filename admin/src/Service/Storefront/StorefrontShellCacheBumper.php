<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\StorefrontShellCacheMeta;
use Symfony\Component\Uid\Uuid;

final class StorefrontShellCacheBumper
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function bump(): int
    {
        $id = Uuid::fromString(StorefrontShellCacheMeta::SINGLETON_ID);
        $meta = $this->entityManager->find(StorefrontShellCacheMeta::class, $id);
        if (!$meta instanceof StorefrontShellCacheMeta) {
            $meta = new StorefrontShellCacheMeta($id);
            $this->entityManager->persist($meta);
        }
        $meta->bump();
        $this->entityManager->flush();

        return $meta->getRevision();
    }
}