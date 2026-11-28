<?php

declare(strict_types=1);

namespace App\Service\Storefront;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\BannerSlide;
use Marketplace\Persistence\Entity\Storefront\HomepageSection;
use Marketplace\Persistence\Storefront\HomepageBannerSlots;
use Symfony\Component\Uid\Uuid;

final class HomepageBannerService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function bannerSection(): HomepageSection
    {
        $id = Uuid::fromString(HomepageBannerSlots::SECTION_ID);
        $section = $this->entityManager->find(HomepageSection::class, $id);
        if (!$section instanceof HomepageSection) {
            $section = new HomepageSection($id);
            $section->setType(HomepageSection::TYPE_BANNER);
            $section->setTitle(null);
            $section->setSortOrder(0);
            $section->setVisible(true);
            $section->setHideWhenEmpty(true);
            $this->entityManager->persist($section);
            $this->entityManager->flush();
        }

        return $section;
    }

    /**
     * @return list<BannerSlide>
     */
    public function allSlidesOrdered(): array
    {
        $section = $this->bannerSection();

        /** @var list<BannerSlide> $slides */
        $slides = $this->entityManager->createQueryBuilder()
            ->select('b')
            ->from(BannerSlide::class, 'b')
            ->where('b.section = :section')
            ->setParameter('section', $section)
            ->orderBy('b.sortOrder', 'ASC')
            ->addOrderBy('b.id', 'ASC')
            ->getQuery()
            ->getResult();

        return $slides;
    }

    public function nextSortOrder(): int
    {
        $section = $this->bannerSection();
        $max = $this->entityManager->createQueryBuilder()
            ->select('MAX(b.sortOrder)')
            ->from(BannerSlide::class, 'b')
            ->where('b.section = :section')
            ->setParameter('section', $section)
            ->getQuery()
            ->getSingleScalarResult();

        if (!\is_int($max) && !\is_string($max)) {
            return 0;
        }

        return ((int) $max) + 10;
    }

    /**
     * Ids of banners that appear on the storefront (top {@see HomepageBannerSlots::SLOT_COUNT} eligible).
     *
     * @return list<string>
     */
    public function liveStorefrontBannerIds(): array
    {
        $ids = [];
        foreach ($this->allSlidesOrdered() as $slide) {
            if (!$slide->isVisible()) {
                continue;
            }
            if (trim($slide->getCollapsedImageUrl()) === '' || trim($slide->getExpandedImageUrl()) === '') {
                continue;
            }
            if (trim($slide->getHref()) === '') {
                continue;
            }
            $ids[] = $slide->getId()->toRfc4122();
            if (\count($ids) >= HomepageBannerSlots::SLOT_COUNT) {
                break;
            }
        }

        return $ids;
    }

    public function isStorefrontEligible(BannerSlide $slide): bool
    {
        return $slide->isVisible()
            && trim($slide->getCollapsedImageUrl()) !== ''
            && trim($slide->getExpandedImageUrl()) !== ''
            && trim($slide->getHref()) !== '';
    }
}