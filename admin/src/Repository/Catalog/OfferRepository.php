<?php

declare(strict_types=1);

namespace App\Repository\Catalog;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Marketplace\Persistence\Entity\Catalog\Offer;

/** @extends ServiceEntityRepository<Offer> */
final class OfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offer::class);
    }

    /**
     * @return list<Offer>
     */
    public function findAllWithProductOrdered(): array
    {
        return $this->createQueryBuilder('o')
            ->innerJoin('o.product', 'p')->addSelect('p')
            ->orderBy('p.title', 'ASC')
            ->addOrderBy('o.sellerName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<array{name: string, offerCount: int}>
     */
    public function summarizeBySellerName(): array
    {
        $rows = $this->createQueryBuilder('o')
            ->select('o.sellerName AS name', 'COUNT(o.id) AS offerCount')
            ->groupBy('o.sellerName')
            ->orderBy('o.sellerName', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(
            static fn (array $row): array => [
                'name' => (string) $row['name'],
                'offerCount' => (int) $row['offerCount'],
            ],
            $rows,
        );
    }
}