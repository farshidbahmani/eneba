<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Cms;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cms_site_settings')]
class SiteSettings
{
    public const SINGLETON_ID = '00000000-0000-4000-8000-000000000001';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $websiteName;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $websiteTagline = null;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'logo_media_id', onDelete: 'SET NULL')]
    private ?MediaAsset $logo = null;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'favicon_media_id', onDelete: 'SET NULL')]
    private ?MediaAsset $favicon = null;

    #[ORM\Column(length: 16)]
    private string $defaultLocale = 'en';

    /** @var list<string> */
    #[ORM\Column(type: 'json')]
    private array $supportedLocales = ['en'];

    #[ORM\Column(length: 8)]
    private string $defaultCurrency = 'EUR';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $contactEmail = null;

    /** @var array<string, string> */
    #[ORM\Column(type: 'json')]
    private array $socialLinks = [];

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $copyrightText = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
        $this->websiteName = 'Marketplace';
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getWebsiteName(): string
    {
        return $this->websiteName;
    }

    public function setWebsiteName(string $websiteName): void
    {
        $this->websiteName = $websiteName;
        $this->touch();
    }

    public function getWebsiteTagline(): ?string
    {
        return $this->websiteTagline;
    }

    public function setWebsiteTagline(?string $websiteTagline): void
    {
        $this->websiteTagline = $websiteTagline;
        $this->touch();
    }

    public function getLogo(): ?MediaAsset
    {
        return $this->logo;
    }

    public function setLogo(?MediaAsset $logo): void
    {
        $this->logo = $logo;
        $this->touch();
    }

    public function getFavicon(): ?MediaAsset
    {
        return $this->favicon;
    }

    public function setFavicon(?MediaAsset $favicon): void
    {
        $this->favicon = $favicon;
        $this->touch();
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function setDefaultLocale(string $defaultLocale): void
    {
        $this->defaultLocale = $defaultLocale;
        $this->touch();
    }

    /** @return list<string> */
    public function getSupportedLocales(): array
    {
        return $this->supportedLocales;
    }

    /** @param list<string> $supportedLocales */
    public function setSupportedLocales(array $supportedLocales): void
    {
        $this->supportedLocales = array_values(array_unique($supportedLocales));
        $this->touch();
    }

    public function getDefaultCurrency(): string
    {
        return $this->defaultCurrency;
    }

    public function setDefaultCurrency(string $defaultCurrency): void
    {
        $this->defaultCurrency = $defaultCurrency;
        $this->touch();
    }

    public function getContactEmail(): ?string
    {
        return $this->contactEmail;
    }

    public function setContactEmail(?string $contactEmail): void
    {
        $this->contactEmail = $contactEmail;
        $this->touch();
    }

    /** @return array<string, string> */
    public function getSocialLinks(): array
    {
        return $this->socialLinks;
    }

    /** @param array<string, string> $socialLinks */
    public function setSocialLinks(array $socialLinks): void
    {
        $this->socialLinks = $socialLinks;
        $this->touch();
    }

    public function getCopyrightText(): ?string
    {
        return $this->copyrightText;
    }

    public function setCopyrightText(?string $copyrightText): void
    {
        $this->copyrightText = $copyrightText;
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