<?php

declare(strict_types=1);

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Marketplace\Persistence\Entity\Cms\MediaAsset;

/**
 * @extends ServiceEntityRepository<MediaAsset>
 */
final class MediaAssetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MediaAsset::class);
    }

    /**
     * @return list<MediaAsset>
     */
    public function search(
        ?string $query,
        ?string $typeFilter,
        ?\DateTimeImmutable $createdFrom,
        ?\DateTimeImmutable $createdTo,
        int $limit,
        int $offset,
    ): array {
        $qb = $this->createQueryBuilder('m')
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== null && $query !== '') {
            $qb->andWhere('LOWER(m.originalFilename) LIKE :q OR LOWER(m.altText) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($query).'%');
        }

        if ($typeFilter === 'image') {
            $qb->andWhere('m.mimeType LIKE :imagePrefix')
                ->setParameter('imagePrefix', 'image/%');
        } elseif ($typeFilter === 'video') {
            $qb->andWhere('m.mimeType LIKE :videoPrefix')
                ->setParameter('videoPrefix', 'video/%');
        } elseif ($typeFilter === 'audio') {
            $qb->andWhere('m.mimeType LIKE :audioPrefix')
                ->setParameter('audioPrefix', 'audio/%');
        } elseif ($typeFilter === 'document') {
            $qb->andWhere('m.mimeType IN (:docTypes)')
                ->setParameter('docTypes', ['application/pdf', 'text/plain', 'application/json']);
        }

        if ($createdFrom !== null) {
            $qb->andWhere('m.createdAt >= :from')->setParameter('from', $createdFrom);
        }

        if ($createdTo !== null) {
            $qb->andWhere('m.createdAt <= :to')->setParameter('to', $createdTo);
        }

        /** @var list<MediaAsset> */
        return $qb->getQuery()->getResult();
    }

    public function countSearch(
        ?string $query,
        ?string $typeFilter,
        ?\DateTimeImmutable $createdFrom,
        ?\DateTimeImmutable $createdTo,
    ): int {
        $qb = $this->createQueryBuilder('m')
            ->select('COUNT(m.id)');

        if ($query !== null && $query !== '') {
            $qb->andWhere('LOWER(m.originalFilename) LIKE :q OR LOWER(m.altText) LIKE :q')
                ->setParameter('q', '%'.mb_strtolower($query).'%');
        }

        if ($typeFilter === 'image') {
            $qb->andWhere('m.mimeType LIKE :imagePrefix')
                ->setParameter('imagePrefix', 'image/%');
        } elseif ($typeFilter === 'video') {
            $qb->andWhere('m.mimeType LIKE :videoPrefix')
                ->setParameter('videoPrefix', 'video/%');
        } elseif ($typeFilter === 'audio') {
            $qb->andWhere('m.mimeType LIKE :audioPrefix')
                ->setParameter('audioPrefix', 'audio/%');
        } elseif ($typeFilter === 'document') {
            $qb->andWhere('m.mimeType IN (:docTypes)')
                ->setParameter('docTypes', ['application/pdf', 'text/plain', 'application/json']);
        }

        if ($createdFrom !== null) {
            $qb->andWhere('m.createdAt >= :from')->setParameter('from', $createdFrom);
        }

        if ($createdTo !== null) {
            $qb->andWhere('m.createdAt <= :to')->setParameter('to', $createdTo);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }
}