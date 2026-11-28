<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;

final class NavigationTreeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<NavigationItem>
     */
    public function allItemsFlat(): array
    {
        /** @var list<NavigationItem> */
        return $this->entityManager->createQueryBuilder()
            ->select('n')
            ->from(NavigationItem::class, 'n')
            ->orderBy('n.sortOrder', 'ASC')
            ->addOrderBy('n.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @param list<array{id: string, parentId: string|null, sortOrder: int}> $rows */
    public function applyReorder(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $byId = [];
        foreach ($this->allItemsFlat() as $item) {
            $byId[$item->getId()->toRfc4122()] = $item;
        }

        foreach ($rows as $row) {
            $id = $row['id'];
            if (!isset($byId[$id])) {
                throw new \InvalidArgumentException(sprintf('Unknown navigation item "%s".', $id));
            }
        }

        if (\count($rows) !== \count($byId)) {
            throw new \InvalidArgumentException('Reorder payload must include every navigation item.');
        }

        foreach ($rows as $row) {
            $item = $byId[$row['id']];
            $parentId = $row['parentId'];
            $parent = null;
            if ($parentId !== null && $parentId !== '') {
                if (!isset($byId[$parentId])) {
                    throw new \InvalidArgumentException(sprintf('Unknown parent "%s".', $parentId));
                }
                $parent = $byId[$parentId];
                if ($parent->getId()->equals($item->getId())) {
                    throw new \InvalidArgumentException('An item cannot be its own parent.');
                }
                if ($this->isDescendantOf($item, $parent)) {
                    throw new \InvalidArgumentException('Cannot move an item under its own descendant.');
                }
            }
            $item->setParent($parent);
            $item->setSortOrder(max(0, (int) $row['sortOrder']));
        }

        $this->entityManager->flush();
    }

    private function isDescendantOf(NavigationItem $ancestor, NavigationItem $candidate): bool
    {
        $current = $candidate->getParent();
        while ($current !== null) {
            if ($current->getId()->equals($ancestor->getId())) {
                return true;
            }
            $current = $current->getParent();
        }

        return false;
    }
}