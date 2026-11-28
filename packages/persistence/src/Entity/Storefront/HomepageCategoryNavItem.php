<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconConfig;
use Marketplace\Persistence\Storefront\HomepageCategoryNavIconTypes;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_homepage_category_nav_item')]
class HomepageCategoryNavItem
{
    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $iconConfig;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $label;

    #[ORM\Column(length: 32)]
    private string $linkKind;

    #[ORM\Column(length: 512)]
    private string $href;

    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column]
    private bool $visible = true;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
        $this->iconConfig = HomepageCategoryNavIconConfig::defaultImage();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function getLinkKind(): string
    {
        return $this->linkKind;
    }

    public function setLinkKind(string $linkKind): void
    {
        $this->linkKind = $linkKind;
    }

    public function getHref(): string
    {
        return $this->href;
    }

    public function setHref(string $href): void
    {
        $this->href = $href;
    }

    /** @return array<string, mixed> */
    public function getIconConfig(): array
    {
        return $this->iconConfig;
    }

    /** @param array<string, mixed> $iconConfig */
    public function setIconConfig(array $iconConfig): void
    {
        $this->iconConfig = $iconConfig;
    }

    public function getIconType(): string
    {
        return HomepageCategoryNavIconConfig::typeFromArray($this->iconConfig);
    }

    public function getIconImageUrl(): string
    {
        return HomepageCategoryNavIconConfig::imageUrlFromArray($this->iconConfig);
    }

    public function getIconSvgMarkup(): string
    {
        return HomepageCategoryNavIconConfig::svgMarkupFromArray($this->iconConfig);
    }

    public function hasDisplayableIcon(): bool
    {
        if ($this->getIconType() === HomepageCategoryNavIconTypes::SVG) {
            return trim($this->getIconSvgMarkup()) !== '';
        }

        return trim($this->getIconImageUrl()) !== '';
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
}