<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Marketplace\Persistence\Entity\Storefront\NavigationItem;

/**
 * Builds a nested tree for admin templates (any depth) from a flat query.
 *
 * @phpstan-type NavTreeNode array{item: NavigationItem, children: list<NavTreeNode>}
 */
final class NavigationAdminTreeBuilder
{
    public function __construct(
        private readonly NavigationTreeService $treeService,
    ) {
    }

    /**
     * @return list<NavTreeNode>
     */
    public function build(): array
    {
        $items = $this->treeService->allItemsFlat();
        $byParent = [];

        foreach ($items as $item) {
            $parentKey = $item->getParent()?->getId()->toRfc4122() ?? 'root';
            $byParent[$parentKey][] = $item;
        }

        foreach ($byParent as &$siblings) {
            usort($siblings, static function (NavigationItem $a, NavigationItem $b): int {
                return $a->getSortOrder() <=> $b->getSortOrder() ?: $a->getId()->toRfc4122() <=> $b->getId()->toRfc4122();
            });
        }
        unset($siblings);

        $build = function (string $parentKey) use (&$build, $byParent): array {
            $nodes = [];
            foreach ($byParent[$parentKey] ?? [] as $item) {
                $nodes[] = [
                    'item' => $item,
                    'children' => $build($item->getId()->toRfc4122()),
                ];
            }

            return $nodes;
        };

        return $build('root');
    }
}