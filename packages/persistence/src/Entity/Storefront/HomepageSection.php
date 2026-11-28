<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_homepage_section')]
class HomepageSection
{
    public const TYPE_BANNER = 'banner';
    public const TYPE_PRODUCT_RAIL = 'product_rail';
    public const TYPE_CATEGORY_SHORTCUTS = 'category_shortcuts';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 32)]
    private string $type;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column]
    private bool $visible = true;

    #[ORM\Column]
    private bool $hideWhenEmpty = true;

    #[ORM\ManyToOne(targetEntity: ProductCollection::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?ProductCollection $productCollection = null;

    /** @var Collection<int, BannerSlide> */
    #[ORM\OneToMany(targetEntity: BannerSlide::class, mappedBy: 'section', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $bannerSlides;

    /** @var Collection<int, CategoryShortcut> */
    #[ORM\OneToMany(targetEntity: CategoryShortcut::class, mappedBy: 'section', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC', 'id' => 'ASC'])]
    private Collection $categoryShortcuts;

    public function __construct(Uuid $id, string $type)
    {
        $this->id = $id;
        $this->type = $type;
        $this->bannerSlides = new ArrayCollection();
        $this->categoryShortcuts = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): void
    {
        $this->title = $title;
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

    public function isHideWhenEmpty(): bool
    {
        return $this->hideWhenEmpty;
    }

    public function setHideWhenEmpty(bool $hideWhenEmpty): void
    {
        $this->hideWhenEmpty = $hideWhenEmpty;
    }

    public function getProductCollection(): ?ProductCollection
    {
        return $this->productCollection;
    }

    public function setProductCollection(?ProductCollection $productCollection): void
    {
        $this->productCollection = $productCollection;
    }

    /** @return Collection<int, BannerSlide> */
    public function getBannerSlides(): Collection
    {
        return $this->bannerSlides;
    }

    public function addBannerSlide(BannerSlide $slide): void
    {
        if (!$this->bannerSlides->contains($slide)) {
            $this->bannerSlides->add($slide);
            $slide->setSection($this);
        }
    }

    /** @return Collection<int, CategoryShortcut> */
    public function getCategoryShortcuts(): Collection
    {
        return $this->categoryShortcuts;
    }

    public function addCategoryShortcut(CategoryShortcut $shortcut): void
    {
        if (!$this->categoryShortcuts->contains($shortcut)) {
            $this->categoryShortcuts->add($shortcut);
            $shortcut->setSection($this);
        }
    }
}