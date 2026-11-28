<?php

declare(strict_types=1);

namespace App\Repository\Catalog;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Marketplace\Persistence\Entity\Storefront\ProductCollection;

/** @extends ServiceEntityRepository<ProductCollection> */
final class ProductCollectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductCollection::class);
    }

    /** @return list<ProductCollection> */
    public function findAllOrderedBySlug(): array
    {
        /** @var list<ProductCollection> $rows */
        $rows = $this->createQueryBuilder('c')
            ->orderBy('c.slug', 'ASC')
            ->getQuery()
            ->getResult();

        return $rows;
    }
}