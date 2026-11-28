<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Symfony\Component\Uid\Uuid;

final class FooterLinkTreeService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @return list<FooterLink> */
    public function linksForColumn(FooterColumn $column): array
    {
        /** @var list<FooterLink> */
        return $this->entityManager->createQueryBuilder()
            ->select('l')
            ->from(FooterLink::class, 'l')
            ->where('l.column = :column')
            ->setParameter('column', $column)
            ->orderBy('l.sortOrder', 'ASC')
            ->addOrderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<array{id: string, parentId: string|null, sortOrder: int, columnId: string}> $rows
     */
    public function applyReorder(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $columnIds = [];
        foreach ($rows as $row) {
            $columnIds[$row['columnId']] = true;
        }
        if (\count($columnIds) !== 1) {
            throw new \InvalidArgumentException('All links in one reorder batch must belong to the same column.');
        }
        $columnId = array_key_first($columnIds);
        $column = $this->entityManager->find(FooterColumn::class, Uuid::fromString($columnId));
        if (!$column instanceof FooterColumn) {
            throw new \InvalidArgumentException('Unknown footer column.');
        }

        $byId = [];
        foreach ($this->linksForColumn($column) as $link) {
            $byId[$link->getId()->toRfc4122()] = $link;
        }

        foreach ($rows as $row) {
            if (!isset($byId[$row['id']])) {
                throw new \InvalidArgumentException(sprintf('Unknown footer link "%s".', $row['id']));
            }
        }

        if (\count($rows) !== \count($byId)) {
            throw new \InvalidArgumentException('Reorder payload must include every link in the column.');
        }

        foreach ($rows as $row) {
            $link = $byId[$row['id']];
            $parentId = $row['parentId'];
            $parent = null;
            if ($parentId !== null && $parentId !== '') {
                if (!isset($byId[$parentId])) {
                    throw new \InvalidArgumentException(sprintf('Unknown parent "%s".', $parentId));
                }
                $parent = $byId[$parentId];
            }
            $link->setParent($parent);
            $link->setSortOrder(max(0, (int) $row['sortOrder']));
        }

        $this->entityManager->flush();
    }
}