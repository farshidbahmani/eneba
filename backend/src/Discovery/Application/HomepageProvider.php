<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Marketplace\Persistence\Entity\Storefront\BannerSlide;
use Marketplace\Persistence\Entity\Storefront\CategoryShortcut;
use Marketplace\Persistence\Entity\Storefront\HomepageCategoryNavItem;
use Marketplace\Persistence\Entity\Storefront\HomepageSection;
use Marketplace\Persistence\Storefront\HomepageBannerSlots;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconTypes;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Doctrine\ORM\EntityManagerInterface;

final class HomepageProvider
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductCollectionResolver $collectionResolver,
        private readonly StoredMediaUrlResolver $storedMediaUrls,
    ) {
    }

    /**
     * @return array{sections: list<array<string, mixed>>}
     */
    public function getHomepage(): array
    {
        /** @var list<HomepageSection> $sections */
        $sections = $this->entityManager->createQueryBuilder()
            ->select('s')
            ->from(HomepageSection::class, 's')
            ->where('s.visible = true')
            ->orderBy('s.sortOrder', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();

        $payload = [];
        foreach ($sections as $section) {
            $content = $this->buildContent($section);
            if ($content === null) {
                continue;
            }

            $payload[] = [
                'id' => $section->getId()->toRfc4122(),
                'type' => $section->getType(),
                'title' => $section->getTitle(),
                'sortOrder' => $section->getSortOrder(),
                'content' => $content,
            ];
        }

        $response = ['sections' => $payload];
        $categoryNavigation = $this->buildCategoryNavigation();
        if ($categoryNavigation !== null) {
            $response['categoryNavigation'] = $categoryNavigation;
        }

        return $response;
    }

    /**
     * @return array{items: list<array<string, mixed>>}|null
     */
    private function buildCategoryNavigation(): ?array
    {
        /** @var list<HomepageCategoryNavItem> $entities */
        $entities = $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(HomepageCategoryNavItem::class, 'i')
            ->where('i.visible = true')
            ->orderBy('i.sortOrder', 'ASC')
            ->addOrderBy('i.id', 'ASC')
            ->getQuery()
            ->getResult();

        $items = [];
        foreach ($entities as $item) {
            if (!$item->hasDisplayableIcon() || trim($item->getHref()) === '' || trim($item->getLabel()) === '') {
                continue;
            }
            $items[] = $this->mapCategoryNavItem($item);
        }

        if ($items === []) {
            return null;
        }

        return ['items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCategoryNavItem(HomepageCategoryNavItem $item): array
    {
        $data = [
            'id' => $item->getId()->toRfc4122(),
            'label' => $item->getLabel(),
            'icon' => $this->mapCategoryNavIcon($item),
            'href' => $item->getHref(),
            'linkKind' => $item->getLinkKind(),
            'sortOrder' => $item->getSortOrder(),
        ];

        if ($item->getLinkKind() === NavigationLinkKinds::EXTERNAL) {
            $data['openInNewTab'] = true;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapCategoryNavIcon(HomepageCategoryNavItem $item): array
    {
        if ($item->getIconType() === HomepageCategoryNavIconTypes::SVG) {
            return [
                'type' => HomepageCategoryNavIconTypes::SVG,
                'svgMarkup' => $item->getIconSvgMarkup(),
            ];
        }

        $url = $item->getIconImageUrl();

        return [
            'type' => HomepageCategoryNavIconTypes::IMAGE,
            'imageUrl' => $this->storedMediaUrls->resolve($url) ?? $url,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildContent(HomepageSection $section): ?array
    {
        return match ($section->getType()) {
            HomepageSection::TYPE_BANNER => $this->buildBannerContent($section),
            HomepageSection::TYPE_PRODUCT_RAIL => $this->buildProductRailContent($section),
            HomepageSection::TYPE_CATEGORY_SHORTCUTS => $this->buildShortcutsContent($section),
            default => null,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildBannerContent(HomepageSection $section): ?array
    {
        /** @var list<BannerSlide> $slideEntities */
        $slideEntities = $section->getBannerSlides()->toArray();
        usort(
            $slideEntities,
            static fn (BannerSlide $a, BannerSlide $b): int => $a->getSortOrder() <=> $b->getSortOrder()
                ?: $a->getId()->toRfc4122() <=> $b->getId()->toRfc4122(),
        );

        $slides = [];
        foreach ($slideEntities as $slide) {
            if (!$slide->isVisible()) {
                continue;
            }
            if (trim($slide->getCollapsedImageUrl()) === '' || trim($slide->getExpandedImageUrl()) === '') {
                continue;
            }
            if (trim($slide->getHref()) === '') {
                continue;
            }
            $slides[] = $this->mapBannerSlide($slide);
            if (\count($slides) >= HomepageBannerSlots::SLOT_COUNT) {
                break;
            }
        }

        if (\count($slides) !== HomepageBannerSlots::SLOT_COUNT) {
            return null;
        }

        return ['banners' => $slides];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildProductRailContent(HomepageSection $section): ?array
    {
        $collection = $section->getProductCollection();
        if ($collection === null) {
            return $section->isHideWhenEmpty() ? null : ['collectionSlug' => '', 'items' => []];
        }

        $items = $this->collectionResolver->resolveItems($collection);

        if ($items === [] && $section->isHideWhenEmpty()) {
            return null;
        }

        return [
            'collectionSlug' => $collection->getSlug(),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildShortcutsContent(HomepageSection $section): ?array
    {
        $items = [];
        foreach ($section->getCategoryShortcuts() as $shortcut) {
            if (!$shortcut->isVisible()) {
                continue;
            }
            $items[] = [
                'genre' => $shortcut->getGenre(),
                'label' => $shortcut->getLabel(),
            ];
        }

        if ($items === [] && $section->isHideWhenEmpty()) {
            return null;
        }

        return ['items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapBannerSlide(BannerSlide $slide): array
    {
        $data = [
            'id' => $slide->getId()->toRfc4122(),
            'sortOrder' => $slide->getSortOrder(),
            'collapsedImageUrl' => $this->storedMediaUrls->resolve($slide->getCollapsedImageUrl()) ?? $slide->getCollapsedImageUrl(),
            'expandedImageUrl' => $this->storedMediaUrls->resolve($slide->getExpandedImageUrl()) ?? $slide->getExpandedImageUrl(),
            'href' => $slide->getHref(),
        ];

        if ($slide->getHeadline() !== null) {
            $data['headline'] = $slide->getHeadline();
        }
        if ($slide->getSubheadline() !== null) {
            $data['subheadline'] = $slide->getSubheadline();
        }
        if ($slide->getCtaLabel() !== null) {
            $data['ctaLabel'] = $slide->getCtaLabel();
        }

        return $data;
    }
}