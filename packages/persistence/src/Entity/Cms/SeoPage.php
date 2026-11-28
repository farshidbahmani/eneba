<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Cms;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cms_seo_page')]
class SeoPage
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255, unique: true)]
    private string $pathPattern;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $metaTitle = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $metaDescription = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $keywords = null;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $robotsDirective = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Uuid $id, string $pathPattern)
    {
        $this->id = $id;
        $this->pathPattern = $pathPattern;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getPathPattern(): string
    {
        return $this->pathPattern;
    }

    public function setPathPattern(string $pathPattern): void
    {
        $this->pathPattern = $pathPattern;
        $this->touch();
    }

    public function getMetaTitle(): ?string
    {
        return $this->metaTitle;
    }

    public function setMetaTitle(?string $metaTitle): void
    {
        $this->metaTitle = $metaTitle;
        $this->touch();
    }

    public function getMetaDescription(): ?string
    {
        return $this->metaDescription;
    }

    public function setMetaDescription(?string $metaDescription): void
    {
        $this->metaDescription = $metaDescription;
        $this->touch();
    }

    public function getKeywords(): ?string
    {
        return $this->keywords;
    }

    public function setKeywords(?string $keywords): void
    {
        $this->keywords = $keywords;
        $this->touch();
    }

    public function getRobotsDirective(): ?string
    {
        return $this->robotsDirective;
    }

    public function setRobotsDirective(?string $robotsDirective): void
    {
        $this->robotsDirective = $robotsDirective;
        $this->touch();
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}