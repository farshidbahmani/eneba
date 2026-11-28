<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\HomepageCategoryNavItem;

final class HomepageCategoryNavService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<HomepageCategoryNavItem>
     */
    public function allOrdered(): array
    {
        /** @var list<HomepageCategoryNavItem> $items */
        $items = $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(HomepageCategoryNavItem::class, 'i')
            ->orderBy('i.sortOrder', 'ASC')
            ->addOrderBy('i.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $items;
    }

    public function nextSortOrder(): int
    {
        $max = $this->entityManager->createQueryBuilder()
            ->select('MAX(i.sortOrder)')
            ->from(HomepageCategoryNavItem::class, 'i')
            ->getQuery()
            ->getSingleScalarResult();

        if (!\is_int($max) && !\is_string($max)) {
            return 0;
        }

        return ((int) $max) + 10;
    }

    /**
     * @param list<array{id: string, sortOrder: int}> $rows
     */
    public function applyReorder(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $byId = [];
        foreach ($this->allOrdered() as $item) {
            $byId[$item->getId()->toRfc4122()] = $item;
        }

        foreach ($rows as $row) {
            $id = $row['id'];
            if (!isset($byId[$id])) {
                throw new \InvalidArgumentException(sprintf('Unknown item id: %s', $id));
            }
            $byId[$id]->setSortOrder($row['sortOrder']);
        }

        $this->entityManager->flush();
    }
}