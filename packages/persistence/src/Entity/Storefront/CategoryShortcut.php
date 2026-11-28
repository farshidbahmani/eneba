<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_category_shortcut')]
class CategoryShortcut
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: HomepageSection::class, inversedBy: 'categoryShortcuts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private HomepageSection $section;

    #[ORM\Column(length: 32)]
    private string $genre;

    #[ORM\Column(length: 255)]
    private string $label;

    #[ORM\Column]
    private int $sortOrder = 0;

    #[ORM\Column]
    private bool $visible = true;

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

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): void
    {
        $this->genre = $genre;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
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