<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Cms;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cms_seo_global')]
class SeoGlobal
{
    public const SINGLETON_ID = '00000000-0000-4000-8000-000000000002';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $defaultMetaTitle = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $defaultMetaDescription = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $defaultKeywords = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $ogTitle = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $ogDescription = null;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'og_image_media_id', onDelete: 'SET NULL')]
    private ?MediaAsset $ogImage = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $twitterCard = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $twitterTitle = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $twitterDescription = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $canonicalBaseUrl = null;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $robotsDirective = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
        $this->robotsDirective = 'index,follow';
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getDefaultMetaTitle(): ?string
    {
        return $this->defaultMetaTitle;
    }

    public function setDefaultMetaTitle(?string $defaultMetaTitle): void
    {
        $this->defaultMetaTitle = $defaultMetaTitle;
        $this->touch();
    }

    public function getDefaultMetaDescription(): ?string
    {
        return $this->defaultMetaDescription;
    }

    public function setDefaultMetaDescription(?string $defaultMetaDescription): void
    {
        $this->defaultMetaDescription = $defaultMetaDescription;
        $this->touch();
    }

    public function getDefaultKeywords(): ?string
    {
        return $this->defaultKeywords;
    }

    public function setDefaultKeywords(?string $defaultKeywords): void
    {
        $this->defaultKeywords = $defaultKeywords;
        $this->touch();
    }

    public function getOgTitle(): ?string
    {
        return $this->ogTitle;
    }

    public function setOgTitle(?string $ogTitle): void
    {
        $this->ogTitle = $ogTitle;
        $this->touch();
    }

    public function getOgDescription(): ?string
    {
        return $this->ogDescription;
    }

    public function setOgDescription(?string $ogDescription): void
    {
        $this->ogDescription = $ogDescription;
        $this->touch();
    }

    public function getOgImage(): ?MediaAsset
    {
        return $this->ogImage;
    }

    public function setOgImage(?MediaAsset $ogImage): void
    {
        $this->ogImage = $ogImage;
        $this->touch();
    }

    public function getTwitterCard(): ?string
    {
        return $this->twitterCard;
    }

    public function setTwitterCard(?string $twitterCard): void
    {
        $this->twitterCard = $twitterCard;
        $this->touch();
    }

    public function getTwitterTitle(): ?string
    {
        return $this->twitterTitle;
    }

    public function setTwitterTitle(?string $twitterTitle): void
    {
        $this->twitterTitle = $twitterTitle;
        $this->touch();
    }

    public function getTwitterDescription(): ?string
    {
        return $this->twitterDescription;
    }

    public function setTwitterDescription(?string $twitterDescription): void
    {
        $this->twitterDescription = $twitterDescription;
        $this->touch();
    }

    public function getCanonicalBaseUrl(): ?string
    {
        return $this->canonicalBaseUrl;
    }

    public function setCanonicalBaseUrl(?string $canonicalBaseUrl): void
    {
        $this->canonicalBaseUrl = $canonicalBaseUrl;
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