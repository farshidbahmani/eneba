<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Marketplace\Persistence\Entity\Storefront\BannerSlide;
use Marketplace\Persistence\Storefront\HomepageBannerSlots;
use Marketplace\Persistence\Entity\Storefront\CategoryShortcut;
use Marketplace\Persistence\Entity\Storefront\FooterColumn;
use Marketplace\Persistence\Entity\Storefront\FooterLink;
use Marketplace\Persistence\Entity\Storefront\FooterSettings;
use Marketplace\Persistence\Entity\Storefront\FooterSocialLink;
use Marketplace\Persistence\Entity\Storefront\StorefrontShellCacheMeta;
use Marketplace\Persistence\Storefront\FooterLinkKinds;
use Marketplace\Persistence\Entity\Storefront\HomepageSection;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Entity\Storefront\ProductCollection;
use Marketplace\Persistence\Entity\Storefront\ProductCollectionItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * PHPUnit-only catalog + storefront baseline (fixed UUIDs). Not loaded in production kernels.
 */
final class StorefrontTestFixtures
{
    private const MEDIA = 'https://media.example.test';

    public static function applyIdempotentBaseline(EntityManagerInterface $entityManager): void
    {
        $fixtures = new self($entityManager);
        $fixtures->apply();
    }

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    private function apply(): void
    {
        $this->seedProducts();
        $this->seedCollections();
        $this->seedNavigation();
        $this->seedFooter();
        $this->seedHomepage();
        $this->bumpShellCache();

        $this->entityManager->flush();
    }

    private function seedProducts(): void
    {
        $definitions = [
            ['id' => '11111111-1111-4111-8111-111111111111', 'title' => 'Nebula Drift', 'genre' => 'action', 'sales' => 900, 'deal' => false, 'price' => 1999],
            ['id' => '22222222-2222-4222-8222-222222222222', 'title' => 'Crystal Realms', 'genre' => 'rpg', 'sales' => 850, 'deal' => true, 'price' => 2499, 'ref' => 3999],
            ['id' => '33333333-3333-4333-8333-333333333333', 'title' => 'Iron Tactics', 'genre' => 'strategy', 'sales' => 800, 'deal' => true, 'price' => 1799, 'ref' => 2999],
            ['id' => '44444444-4444-4444-8444-444444444444', 'title' => 'Arena Kings', 'genre' => 'sports', 'sales' => 750, 'deal' => false, 'price' => 1499],
            ['id' => '55555555-5555-4555-8555-555555555555', 'title' => 'Forest Odyssey', 'genre' => 'adventure', 'sales' => 700, 'deal' => true, 'price' => 1299, 'ref' => 1999],
            ['id' => '66666666-6666-4666-8666-666666666666', 'title' => 'Star Courier', 'genre' => 'action', 'sales' => 650, 'deal' => false, 'price' => 999],
            ['id' => '77777777-7777-4777-8777-777777777777', 'title' => 'Dungeon Choir', 'genre' => 'rpg', 'sales' => 600, 'deal' => true, 'price' => 1599, 'ref' => 2599],
            ['id' => '88888888-8888-4888-8888-888888888888', 'title' => 'Quick Match', 'genre' => 'sports', 'sales' => 500, 'deal' => false, 'price' => 899],
            ['id' => '99999999-9999-4999-8999-999999999999', 'title' => 'Hidden Trails', 'genre' => 'adventure', 'sales' => 400, 'deal' => false, 'price' => 1199],
            ['id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa', 'title' => 'Hex Commander', 'genre' => 'strategy', 'sales' => 300, 'deal' => true, 'price' => 999, 'ref' => 1499],
        ];

        foreach ($definitions as $def) {
            $id = Uuid::fromString($def['id']);
            $product = $this->entityManager->find(Product::class, $id) ?? new Product($id);
            $product->setTitle($def['title']);
            $thumb = self::MEDIA.'/covers/'.$def['id'].'-thumb.webp';
            if ($product->getThumbnailUrl() === '' || str_contains($product->getThumbnailUrl(), 'media.example.test')) {
                $product->setThumbnailUrl($thumb);
            }
            $product->setPlatform('pc');
            $product->setRegion('global');
            $product->setGenre($def['genre']);
            $product->setSalesCount($def['sales']);
            $product->setIsDeal($def['deal']);
            $product->setReferencePriceCents($def['ref'] ?? null);
            $product->setDescription($def['title'].' — seeded demo game key for the intern marketplace catalog.');
            $product->setFullCoverUrl(self::MEDIA.'/covers/'.$def['id'].'-full.webp');
            $product->setReleaseDate(new \DateTimeImmutable('2020-06-15'));
            $product->setPublisher('Demo Publisher');
            $product->setDeveloper('Demo Studio');

            $offerId = Uuid::v5($id, 'offer');
            $offer = $this->entityManager->find(Offer::class, $offerId);
            if ($offer === null) {
                $offer = new Offer($offerId, $product);
                $product->addOffer($offer);
            }
            $offer->setSellerName('Demo Seller');
            $offer->setPriceCents($def['price']);
            $offer->setAvailability('in_stock');

            $this->entityManager->persist($product);
        }
    }

    private function seedCollections(): void
    {
        $collections = [
            ['id' => 'c0111111-1111-4111-8111-111111111111', 'slug' => 'best-sellers', 'rule' => ProductCollection::RULE_SALES_RANK],
            ['id' => 'c0222222-2222-4222-8222-222222222222', 'slug' => 'deals', 'rule' => ProductCollection::RULE_DEAL_CURATION],
            ['id' => 'c0333333-3333-4333-8333-333333333333', 'slug' => 'featured', 'rule' => ProductCollection::RULE_MANUAL],
        ];

        foreach ($collections as $row) {
            $id = Uuid::fromString($row['id']);
            $collection = $this->entityManager->find(ProductCollection::class, $id)
                ?? new ProductCollection($id, $row['slug'], $row['rule']);
            $this->entityManager->persist($collection);

            if ($row['slug'] === 'deals') {
                $this->replaceCollectionItems($collection, [
                    '22222222-2222-4222-8222-222222222222',
                    '33333333-3333-4333-8333-333333333333',
                    '55555555-5555-4555-8555-555555555555',
                    '77777777-7777-4777-8777-777777777777',
                    'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
                ]);
            }

            if ($row['slug'] === 'featured') {
                $this->replaceCollectionItems($collection, [
                    '11111111-1111-4111-8111-111111111111',
                    '44444444-4444-4444-8444-444444444444',
                    '66666666-6666-4666-8666-666666666666',
                ]);
            }
        }
    }

    /**
     * @param list<string> $productIds
     */
    private function replaceCollectionItems(ProductCollection $collection, array $productIds): void
    {
        $wanted = array_flip($productIds);
        foreach ($collection->getItems()->toArray() as $existing) {
            $pid = $existing->getProduct()->getId()->toRfc4122();
            if (!isset($wanted[$pid])) {
                $collection->getItems()->removeElement($existing);
                $this->entityManager->remove($existing);
            }
        }

        foreach ($productIds as $index => $productId) {
            $product = $this->entityManager->find(Product::class, Uuid::fromString($productId));
            if ($product === null) {
                continue;
            }
            $itemId = Uuid::v5($collection->getId(), 'item-'.$productId);
            $item = $this->entityManager->find(ProductCollectionItem::class, $itemId);
            if ($item === null) {
                $item = new ProductCollectionItem($itemId, $collection, $product);
                $collection->addItem($item);
            }
            $item->setSortOrder($index);
            $this->entityManager->persist($item);
        }
    }

    private function seedNavigation(): void
    {
        $homeId = Uuid::fromString('f0000000-0000-4000-8000-000000000001');
        $storeId = Uuid::fromString('f0000000-0000-4000-8000-000000000002');
        $genresId = Uuid::fromString('f0000000-0000-4000-8000-000000000003');

        $home = $this->upsertNav($homeId, null, 'Home', 'spa_route', '/', 0);
        $store = $this->upsertNav($storeId, null, 'Store', 'spa_route', '/products', 10);
        $genres = $this->upsertNav($genresId, null, 'Genres', 'category_menu', null, 20);

        $this->upsertNav(Uuid::fromString('f0000000-0000-4000-8000-000000000011'), $genres, 'Action', 'listing_filter', '/products?genre=action', 0);
        $this->upsertNav(Uuid::fromString('f0000000-0000-4000-8000-000000000012'), $genres, 'RPG', 'listing_filter', '/products?genre=rpg', 10);

        $this->entityManager->persist($home);
        $this->entityManager->persist($store);
        $this->entityManager->persist($genres);
    }

    private function upsertNav(Uuid $id, ?NavigationItem $parent, string $label, string $kind, ?string $href, int $sort): NavigationItem
    {
        $item = $this->entityManager->find(NavigationItem::class, $id) ?? new NavigationItem($id);
        $item->setParent($parent);
        $item->setLabel($label);
        $item->setLinkKind($kind);
        $item->setHref($href);
        $item->setSortOrder($sort);
        $item->setVisible(true);
        if ($parent !== null) {
            $parent->addChild($item);
        }
        $this->entityManager->persist($item);

        return $item;
    }

    private function seedFooter(): void
    {
        $columns = [
            ['id' => 'f1000000-0000-4000-8000-000000000006', 'title' => 'Payments', 'sort' => 0, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000061', 'label' => 'Visa', 'href' => '/payments'],
                ['id' => 'f1100000-0000-4000-8000-000000000062', 'label' => 'Mastercard', 'href' => '/payments'],
                ['id' => 'f1100000-0000-4000-8000-000000000063', 'label' => 'Apple Pay', 'href' => '/payments'],
                ['id' => 'f1100000-0000-4000-8000-000000000064', 'label' => 'Google Pay', 'href' => '/payments'],
                ['id' => 'f1100000-0000-4000-8000-000000000065', 'label' => 'PayPal', 'href' => '/payments'],
                ['id' => 'f1100000-0000-4000-8000-000000000066', 'label' => 'Crypto', 'href' => '/payments'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000001', 'title' => 'About', 'sort' => 10, 'links' => [
                ['id' => 'f1000000-0000-4000-8000-000000000011', 'label' => 'About us', 'href' => '/about'],
                ['id' => 'f1000000-0000-4000-8000-000000000012', 'label' => 'Contact us', 'href' => '/contact'],
                ['id' => 'f1100000-0000-4000-8000-000000000013', 'label' => 'Careers', 'href' => '/careers'],
                ['id' => 'f1100000-0000-4000-8000-000000000014', 'label' => 'Trust & Transparency', 'href' => '/trust'],
                ['id' => 'f1100000-0000-4000-8000-000000000015', 'label' => 'Engineering', 'href' => '/engineering'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000002', 'title' => 'Buy', 'sort' => 20, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000021', 'label' => 'How to buy', 'href' => '/how-to-buy'],
                ['id' => 'f1100000-0000-4000-8000-000000000022', 'label' => 'Collections', 'href' => '/products'],
                ['id' => 'f1100000-0000-4000-8000-000000000023', 'label' => 'Loyalty program', 'href' => '/loyalty'],
                ['id' => 'f1100000-0000-4000-8000-000000000024', 'label' => 'Discounts', 'href' => '/products?collection=deals'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000003', 'title' => 'Help', 'sort' => 30, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000031', 'label' => 'FAQ', 'href' => '/faq'],
                ['id' => 'f1100000-0000-4000-8000-000000000032', 'label' => 'How to activate', 'href' => '/help/activate'],
                ['id' => 'f1100000-0000-4000-8000-000000000033', 'label' => 'Create a ticket', 'href' => '/support'],
                ['id' => 'f1100000-0000-4000-8000-000000000034', 'label' => 'Return policy', 'href' => '/returns'],
                ['id' => 'f1100000-0000-4000-8000-000000000035', 'label' => 'Content reporting', 'href' => '/report'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000004', 'title' => 'Community', 'sort' => 40, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000041', 'label' => 'Gaming news', 'href' => '/news'],
                ['id' => 'f1100000-0000-4000-8000-000000000042', 'label' => 'Giveaways', 'href' => '/giveaways'],
                ['id' => 'f1100000-0000-4000-8000-000000000043', 'label' => 'Become affiliate', 'href' => '/affiliate'],
                ['id' => 'f1100000-0000-4000-8000-000000000044', 'label' => 'Play and earn', 'href' => '/rewards'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000005', 'title' => 'Business', 'sort' => 50, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000051', 'label' => 'Sell with us', 'href' => '/sell'],
                ['id' => 'f1100000-0000-4000-8000-000000000052', 'label' => 'Advertise with us', 'href' => '/advertise'],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000007', 'title' => 'Reviews', 'sort' => 60, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000071', 'label' => 'Trustpilot', 'href' => 'https://www.trustpilot.com', 'kind' => FooterLinkKinds::EXTERNAL],
            ]],
            ['id' => 'f1000000-0000-4000-8000-000000000008', 'title' => 'Partners', 'sort' => 70, 'links' => [
                ['id' => 'f1100000-0000-4000-8000-000000000081', 'label' => "Editor's Choice", 'href' => '/press'],
                ['id' => 'f1100000-0000-4000-8000-000000000082', 'label' => 'Monster Energy', 'href' => 'https://www.monsterenergy.com', 'kind' => FooterLinkKinds::EXTERNAL],
            ]],
        ];

        foreach ($columns as $columnRow) {
            $columnId = Uuid::fromString($columnRow['id']);
            $column = $this->entityManager->find(FooterColumn::class, $columnId) ?? new FooterColumn($columnId);
            $column->setTitle($columnRow['title']);
            $column->setSortOrder($columnRow['sort']);
            $column->setVisible(true);
            $this->entityManager->persist($column);

            foreach ($columnRow['links'] as $index => $linkRow) {
                $linkId = Uuid::fromString($linkRow['id']);
                $link = $this->entityManager->find(FooterLink::class, $linkId) ?? new FooterLink($linkId, $column);
                $link->setColumn($column);
                $link->setParent(null);
                $link->setLabel($linkRow['label']);
                $link->setHref($linkRow['href']);
                $link->setSortOrder($index * 10);
                $link->setVisible(true);
                $link->setLinkKind($linkRow['kind'] ?? FooterLinkKinds::SPA_ROUTE);
                $column->addLink($link);
                $this->entityManager->persist($link);
            }
        }

        $settingsId = Uuid::fromString(FooterSettings::SINGLETON_ID);
        $settings = $this->entityManager->find(FooterSettings::class, $settingsId) ?? new FooterSettings($settingsId);
        if ($settings->getCopyrightText() === null || $settings->getCopyrightText() === '') {
            $settings->setCopyrightText('Copyright © 2026 Marketplace. All rights reserved.');
        }
        $this->entityManager->persist($settings);

        $socials = [
            ['id' => 'f1200000-0000-4000-8000-000000000001', 'label' => 'Facebook', 'href' => 'https://www.facebook.com'],
            ['id' => 'f1200000-0000-4000-8000-000000000002', 'label' => 'X', 'href' => 'https://x.com'],
            ['id' => 'f1200000-0000-4000-8000-000000000003', 'label' => 'Instagram', 'href' => 'https://www.instagram.com'],
            ['id' => 'f1200000-0000-4000-8000-000000000004', 'label' => 'YouTube', 'href' => 'https://www.youtube.com'],
            ['id' => 'f1200000-0000-4000-8000-000000000005', 'label' => 'Discord', 'href' => 'https://discord.com'],
            ['id' => 'f1200000-0000-4000-8000-000000000006', 'label' => 'Twitch', 'href' => 'https://www.twitch.tv'],
        ];
        foreach ($socials as $index => $row) {
            $id = Uuid::fromString($row['id']);
            $social = $this->entityManager->find(FooterSocialLink::class, $id) ?? new FooterSocialLink($id);
            $social->setLabel($row['label']);
            $social->setHref($row['href']);
            $social->setSortOrder($index * 10);
            $social->setVisible(true);
            $this->entityManager->persist($social);
        }
    }

    private function bumpShellCache(): void
    {
        $id = Uuid::fromString(StorefrontShellCacheMeta::SINGLETON_ID);
        $meta = $this->entityManager->find(StorefrontShellCacheMeta::class, $id) ?? new StorefrontShellCacheMeta($id);
        $meta->bump();
        $this->entityManager->persist($meta);
    }

    private function seedHomepage(): void
    {
        $bannerSectionId = Uuid::fromString(HomepageBannerSlots::SECTION_ID);
        $bestSectionId = Uuid::fromString('e0000000-0000-4000-8000-000000000002');
        $dealsSectionId = Uuid::fromString('e0000000-0000-4000-8000-000000000003');
        $featuredSectionId = Uuid::fromString('e0000000-0000-4000-8000-000000000004');
        $shortcutSectionId = Uuid::fromString('e0000000-0000-4000-8000-000000000005');
        $emptyRailSectionId = Uuid::fromString('e0000000-0000-4000-8000-000000000006');

        $bestCollection = $this->entityManager->find(ProductCollection::class, Uuid::fromString('c0111111-1111-4111-8111-111111111111'));
        $dealsCollection = $this->entityManager->find(ProductCollection::class, Uuid::fromString('c0222222-2222-4222-8222-222222222222'));
        $featuredCollection = $this->entityManager->find(ProductCollection::class, Uuid::fromString('c0333333-3333-4333-8333-333333333333'));

        $banner = $this->upsertSection($bannerSectionId, HomepageSection::TYPE_BANNER, null, 0, true, true);
        $slide1 = $this->entityManager->find(BannerSlide::class, Uuid::fromString(HomepageBannerSlots::SLOT_IDS[0]))
            ?? new BannerSlide(Uuid::fromString(HomepageBannerSlots::SLOT_IDS[0]), $banner);
        $slide1->setSortOrder(0);
        $slide1->setVisible(true);
        $this->keepOrSetSeedImage($slide1, 'collapsed', self::MEDIA.'/banners/deals-rail.webp');
        $this->keepOrSetSeedImage($slide1, 'expanded', self::MEDIA.'/banners/hero-1.webp');
        $slide1->setHref('/products?genre=action');
        $slide1->setHeadline('Top action titles');
        $slide1->setCtaLabel('Shop now');
        $banner->addBannerSlide($slide1);
        $this->entityManager->persist($slide1);

        $slide2 = $this->entityManager->find(BannerSlide::class, Uuid::fromString(HomepageBannerSlots::SLOT_IDS[1]))
            ?? new BannerSlide(Uuid::fromString(HomepageBannerSlots::SLOT_IDS[1]), $banner);
        $slide2->setSortOrder(1);
        $slide2->setVisible(true);
        $this->keepOrSetSeedImage($slide2, 'collapsed', self::MEDIA.'/banners/deals-rail.webp');
        $this->keepOrSetSeedImage($slide2, 'expanded', self::MEDIA.'/banners/deals-rail.webp');
        $slide2->setHref('/products?genre=rpg');
        $slide2->setHeadline('RPG highlights');
        $slide2->setCtaLabel('Browse RPG');
        $banner->addBannerSlide($slide2);
        $this->entityManager->persist($slide2);

        $slide3 = $this->entityManager->find(BannerSlide::class, Uuid::fromString(HomepageBannerSlots::SLOT_IDS[2]))
            ?? new BannerSlide(Uuid::fromString(HomepageBannerSlots::SLOT_IDS[2]), $banner);
        $slide3->setSortOrder(2);
        $slide3->setVisible(true);
        $this->keepOrSetSeedImage($slide3, 'collapsed', self::MEDIA.'/banners/deals-rail.webp');
        $this->keepOrSetSeedImage($slide3, 'expanded', self::MEDIA.'/banners/hero-1.webp');
        $slide3->setHref('/products?genre=strategy');
        $slide3->setHeadline('Strategy picks');
        $banner->addBannerSlide($slide3);
        $this->entityManager->persist($slide3);

        $slide4 = $this->entityManager->find(BannerSlide::class, Uuid::fromString(HomepageBannerSlots::SLOT_IDS[3]))
            ?? new BannerSlide(Uuid::fromString(HomepageBannerSlots::SLOT_IDS[3]), $banner);
        $slide4->setSortOrder(3);
        $slide4->setVisible(true);
        $this->keepOrSetSeedImage($slide4, 'collapsed', self::MEDIA.'/banners/deals-rail.webp');
        $this->keepOrSetSeedImage($slide4, 'expanded', self::MEDIA.'/banners/deals-rail.webp');
        $slide4->setHref('/products');
        $slide4->setHeadline('Browse catalog');
        $banner->addBannerSlide($slide4);
        $this->entityManager->persist($slide4);

        $best = $this->upsertSection($bestSectionId, HomepageSection::TYPE_PRODUCT_RAIL, 'Best sellers', 10, true, true);
        $best->setProductCollection($bestCollection);

        $deals = $this->upsertSection($dealsSectionId, HomepageSection::TYPE_PRODUCT_RAIL, 'Deals', 20, true, true);
        $deals->setProductCollection($dealsCollection);

        $featured = $this->upsertSection($featuredSectionId, HomepageSection::TYPE_PRODUCT_RAIL, 'Featured', 30, true, true);
        $featured->setProductCollection($featuredCollection);

        $shortcuts = $this->upsertSection($shortcutSectionId, HomepageSection::TYPE_CATEGORY_SHORTCUTS, 'Browse by genre', 40, true, false);
        $shortcutRows = [
            ['id' => 'd0000000-0000-4000-8000-000000000001', 'genre' => 'action', 'label' => 'Action', 'sort' => 0],
            ['id' => 'd0000000-0000-4000-8000-000000000002', 'genre' => 'rpg', 'label' => 'RPG', 'sort' => 10],
            ['id' => 'd0000000-0000-4000-8000-000000000003', 'genre' => 'strategy', 'label' => 'Strategy', 'sort' => 20],
        ];
        foreach ($shortcutRows as $row) {
            $sid = Uuid::fromString($row['id']);
            $sc = $this->entityManager->find(CategoryShortcut::class, $sid) ?? new CategoryShortcut($sid, $shortcuts);
            $sc->setGenre($row['genre']);
            $sc->setLabel($row['label']);
            $sc->setSortOrder($row['sort']);
            $sc->setVisible(true);
            $shortcuts->addCategoryShortcut($sc);
            $this->entityManager->persist($sc);
        }

        $emptyRail = $this->upsertSection($emptyRailSectionId, HomepageSection::TYPE_PRODUCT_RAIL, 'Hidden when empty', 50, false, true);
        $emptyRail->setProductCollection($featuredCollection);

        $showEmpty = $this->upsertSection(Uuid::fromString('e0000000-0000-4000-8000-000000000007'), HomepageSection::TYPE_PRODUCT_RAIL, 'Empty rail visible', 60, true, false);
        $showEmpty->setProductCollection($this->manualEmptyCollection());

        $this->entityManager->persist($banner);
        $this->entityManager->persist($best);
        $this->entityManager->persist($deals);
        $this->entityManager->persist($featured);
        $this->entityManager->persist($shortcuts);
        $this->entityManager->persist($emptyRail);
        $this->entityManager->persist($showEmpty);
    }

    private function manualEmptyCollection(): ProductCollection
    {
        $id = Uuid::fromString('c0999999-9999-4999-8999-999999999999');
        $collection = $this->entityManager->find(ProductCollection::class, $id)
            ?? new ProductCollection($id, 'empty-rail-fixture', ProductCollection::RULE_MANUAL);
        $this->entityManager->persist($collection);
        $this->replaceCollectionItems($collection, []);

        return $collection;
    }

    private function upsertSection(
        Uuid $id,
        string $type,
        ?string $title,
        int $sortOrder,
        bool $visible,
        bool $hideWhenEmpty,
    ): HomepageSection {
        $section = $this->entityManager->find(HomepageSection::class, $id) ?? new HomepageSection($id, $type);
        $section->setTitle($title);
        $section->setSortOrder($sortOrder);
        $section->setVisible($visible);
        $section->setHideWhenEmpty($hideWhenEmpty);
        $this->entityManager->persist($section);

        return $section;
    }

    private function keepOrSetSeedImage(BannerSlide $slide, string $slot, string $seedUrl): void
    {
        $current = $slot === 'collapsed' ? $slide->getCollapsedImageUrl() : $slide->getExpandedImageUrl();
        if ($current !== '' && !str_contains($current, 'media.example.test')) {
            return;
        }
        if ($slot === 'collapsed') {
            $slide->setCollapsedImageUrl($seedUrl);
            return;
        }
        $slide->setExpandedImageUrl($seedUrl);
    }
}