<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_footer_social_link')]
class FooterSocialLink
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $label;

    #[ORM\Column(length: 512)]
    private string $href;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'icon_media_id', onDelete: 'SET NULL')]
    private ?MediaAsset $icon = null;

    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column]
    private bool $visible = true;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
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

    public function getHref(): string
    {
        return $this->href;
    }

    public function setHref(string $href): void
    {
        $this->href = $href;
    }

    public function getIcon(): ?MediaAsset
    {
        return $this->icon;
    }

    public function setIcon(?MediaAsset $icon): void
    {
        $this->icon = $icon;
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