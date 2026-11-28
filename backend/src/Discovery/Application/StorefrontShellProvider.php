<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Marketplace\Persistence\Entity\Storefront\FooterSettings;
use Marketplace\Persistence\Entity\Storefront\FooterSocialLink;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Storefront\FooterLinkKinds;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Component\Uid\Uuid;

final class StorefrontShellProvider
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MediaPublicUrlBuilder $mediaUrls,
    ) {
    }

    /**
     * @return array{
     *     navigation: list<array<string, mixed>>,
     *     footer: array{
     *         columns: list<array<string, mixed>>,
     *         branding: array<string, mixed>,
     *         socialLinks: list<array<string, mixed>>
     *     }
     * }
     */
    public function getShell(): array
    {
        /** @var list<NavigationItem> $roots */
        $roots = $this->entityManager->createQueryBuilder()
            ->select('n')
            ->from(NavigationItem::class, 'n')
            ->where('n.parent IS NULL')
            ->andWhere('n.visible = true')
            ->orderBy('n.sortOrder', 'ASC')
            ->addOrderBy('n.id', 'ASC')
            ->getQuery()
            ->getResult();

        /** @var list<FooterColumn> $columns */
        $columns = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(FooterColumn::class, 'c')
            ->where('c.visible = true')
            ->orderBy('c.sortOrder', 'ASC')
            ->addOrderBy('c.id', 'ASC')
            ->getQuery()
            ->getResult();

        $settings = $this->entityManager->find(FooterSettings::class, Uuid::fromString(FooterSettings::SINGLETON_ID));

        /** @var list<FooterSocialLink> $social */
        $social = $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(FooterSocialLink::class, 's')
            ->where('s.visible = true')
            ->orderBy('s.sortOrder', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();

        return [
            'navigation' => array_map(fn (NavigationItem $n) => $this->mapNavItem($n), $roots),
            'footer' => [
                'columns' => array_map(fn (FooterColumn $c) => $this->mapFooterColumn($c), $columns),
                'branding' => $this->mapFooterBranding($settings),
                'socialLinks' => array_map(fn (FooterSocialLink $s) => $this->mapSocialLink($s), $social),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapNavItem(NavigationItem $item): array
    {
        $visibleChildren = [];
        foreach ($item->getChildren() as $child) {
            if ($child->isVisible()) {
                $visibleChildren[] = $this->mapNavItem($child);
            }
        }

        $payload = [
            'id' => $item->getId()->toRfc4122(),
            'label' => $item->getLabel(),
            'sortOrder' => $item->getSortOrder(),
            'linkKind' => $item->getLinkKind(),
        ];

        if ($item->getHref() !== null) {
            $payload['href'] = $item->getHref();
        }

        if ($item->getLinkKind() === NavigationLinkKinds::EXTERNAL) {
            $payload['openInNewTab'] = true;
        }

        if ($visibleChildren !== []) {
            $payload['children'] = $visibleChildren;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFooterColumn(FooterColumn $column): array
    {
        $rootLinks = [];
        foreach ($column->getLinks() as $link) {
            if ($link->getParent() !== null || !$link->isVisible()) {
                continue;
            }
            $rootLinks[] = $this->mapFooterLink($link);
        }

        $payload = [
            'id' => $column->getId()->toRfc4122(),
            'sortOrder' => $column->getSortOrder(),
            'links' => $rootLinks,
        ];

        if ($column->getTitle() !== null) {
            $payload['title'] = $column->getTitle();
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFooterLink(FooterLink $link): array
    {
        $payload = [
            'id' => $link->getId()->toRfc4122(),
            'label' => $link->getLabel(),
            'sortOrder' => $link->getSortOrder(),
            'linkKind' => $link->getLinkKind(),
        ];

        if ($link->getHref() !== null && $link->getHref() !== '') {
            $payload['href'] = $link->getHref();
        }

        if ($link->getLinkKind() === FooterLinkKinds::EXTERNAL) {
            $payload['openInNewTab'] = true;
        }

        $children = [];
        foreach ($link->getChildren() as $child) {
            if ($child->isVisible()) {
                $children[] = $this->mapFooterLink($child);
            }
        }
        if ($children !== []) {
            $payload['children'] = $children;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFooterBranding(?FooterSettings $settings): array
    {
        if ($settings === null) {
            return [];
        }

        $branding = [];
        $logoUrl = $this->mediaUrls->url($settings->getLogo());
        if ($logoUrl !== null) {
            $branding['logoUrl'] = $logoUrl;
        }
        if ($settings->getCopyrightText() !== null && $settings->getCopyrightText() !== '') {
            $branding['copyrightText'] = $settings->getCopyrightText();
        }

        return $branding;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSocialLink(FooterSocialLink $link): array
    {
        $payload = [
            'id' => $link->getId()->toRfc4122(),
            'label' => $link->getLabel(),
            'href' => $link->getHref(),
            'sortOrder' => $link->getSortOrder(),
        ];

        $iconUrl = $this->mediaUrls->url($link->getIcon());
        if ($iconUrl !== null) {
            $payload['iconUrl'] = $iconUrl;
        }

        $payload['openInNewTab'] = true;

        return $payload;
    }
}