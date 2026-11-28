<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_banner_slide')]
class BannerSlide
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: HomepageSection::class, inversedBy: 'bannerSlides')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private HomepageSection $section;

    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column]
    private bool $visible = true;

    #[ORM\Column(length: 512)]
    private string $collapsedImageUrl = '';

    #[ORM\Column(length: 512)]
    private string $expandedImageUrl = '';

    #[ORM\Column(length: 512)]
    private string $href;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $headline = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $subheadline = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ctaLabel = null;

    public function __construct(Uuid $id, HomepageSection $section)
    {
        $this->id = $id;
        $this->section = $section;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getSection(): HomepageSection
    {
        return $this->section;
    }

    public function setSection(HomepageSection $section): void
    {
        $this->section = $section;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): void
    {
        $this->visible = $visible;
    }

    public function getCollapsedImageUrl(): string
    {
        return $this->collapsedImageUrl;
    }

    public function setCollapsedImageUrl(string $collapsedImageUrl): void
    {
        $this->collapsedImageUrl = $collapsedImageUrl;
    }

    public function getExpandedImageUrl(): string
    {
        return $this->expandedImageUrl;
    }

    public function setExpandedImageUrl(string $expandedImageUrl): void
    {
        $this->expandedImageUrl = $expandedImageUrl;
    }

    public function getHref(): string
    {
        return $this->href;
    }

    public function setHref(string $href): void
    {
        $this->href = $href;
    }

    public function getHeadline(): ?string
    {
        return $this->headline;
    }

    public function setHeadline(?string $headline): void
    {
        $this->headline = $headline;
    }

    public function getSubheadline(): ?string
    {
        return $this->subheadline;
    }

    public function setSubheadline(?string $subheadline): void
    {
        $this->subheadline = $subheadline;
    }

    public function getCtaLabel(): ?string
    {
        return $this->ctaLabel;
    }

    public function setCtaLabel(?string $ctaLabel): void
    {
        $this->ctaLabel = $ctaLabel;
    }
}