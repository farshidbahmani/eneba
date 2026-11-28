<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;

final class FooterAdminTreeBuilder
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<array{
     *     column: FooterColumn,
     *     links: list<array{link: FooterLink, children: list<array{link: FooterLink, children: list<mixed>}>}>
     * }>
     */
    public function buildColumns(): array
    {
        /** @var list<FooterColumn> $columns */
        $columns = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(FooterColumn::class, 'c')
            ->orderBy('c.sortOrder', 'ASC')
            ->addOrderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();

        $out = [];
        foreach ($columns as $column) {
            $out[] = [
                'column' => $column,
                'links' => $this->buildLinkNodes($column, null),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{link: FooterLink, children: list<mixed>}>
     */
    private function buildLinkNodes(FooterColumn $column, ?FooterLink $parent): array
    {
        $nodes = [];
        foreach ($column->getLinks() as $link) {
            $linkParent = $link->getParent();
            if (($parent === null && $linkParent !== null) || ($parent !== null && ($linkParent === null || !$linkParent->getId()->equals($parent->getId())))) {
                continue;
            }
            $nodes[] = [
                'link' => $link,
                'children' => $this->buildLinkNodes($column, $link),
            ];
        }

        usort($nodes, static fn (array $a, array $b): int => $a['link']->getSortOrder() <=> $b['link']->getSortOrder());

        return $nodes;
    }
}