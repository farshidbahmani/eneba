<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Catalog;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Catalog\CatalogFacets;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_product')]
class Product
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 512)]
    private string $thumbnailUrl;

    #[ORM\Column(length: 32)]
    private string $platform;

    #[ORM\Column(length: 32)]
    private string $region;

    #[ORM\Column(length: 32)]
    private string $genre;

    #[ORM\Column]
    private int $salesCount = 0;

    #[ORM\Column]
    private bool $isDeal = false;

    #[ORM\Column(nullable: true)]
    private ?int $referencePriceCents = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(length: 512)]
    private string $fullCoverUrl = '';

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $releaseDate;

    #[ORM\Column(length: 255)]
    private string $publisher = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $developer = null;

    #[ORM\Column(length: 32)]
    private string $productType = CatalogFacets::PRODUCT_TYPE_GAME_KEY;

    /** @var Collection<int, Offer> */
    #[ORM\OneToMany(targetEntity: Offer::class, mappedBy: 'product', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $offers;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
        $this->offers = new ArrayCollection();
        $this->releaseDate = new \DateTimeImmutable('2000-01-01');
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getThumbnailUrl(): string
    {
        return $this->thumbnailUrl;
    }

    public function setThumbnailUrl(string $thumbnailUrl): void
    {
        $this->thumbnailUrl = $thumbnailUrl;
    }

    public function getPlatform(): string
    {
        return $this->platform;
    }

    public function setPlatform(string $platform): void
    {
        $this->platform = $platform;
    }

    public function getRegion(): string
    {
        return $this->region;
    }

    public function setRegion(string $region): void
    {
        $this->region = $region;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): void
    {
        $this->genre = $genre;
    }

    public function getSalesCount(): int
    {
        return $this->salesCount;
    }

    public function setSalesCount(int $salesCount): void
    {
        $this->salesCount = $salesCount;
    }

    public function isDeal(): bool
    {
        return $this->isDeal;
    }

    public function setIsDeal(bool $isDeal): void
    {
        $this->isDeal = $isDeal;
    }

    public function getReferencePriceCents(): ?int
    {
        return $this->referencePriceCents;
    }

    public function setReferencePriceCents(?int $referencePriceCents): void
    {
        $this->referencePriceCents = $referencePriceCents;
    }

    /** @return Collection<int, Offer> */
    public function getOffers(): Collection
    {
        return $this->offers;
    }

    public function addOffer(Offer $offer): void
    {
        if (!$this->offers->contains($offer)) {
            $this->offers->add($offer);
            $offer->setProduct($this);
        }
    }

    public function removeOffer(Offer $offer): void
    {
        $this->offers->removeElement($offer);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getFullCoverUrl(): string
    {
        return $this->fullCoverUrl;
    }

    public function setFullCoverUrl(string $fullCoverUrl): void
    {
        $this->fullCoverUrl = $fullCoverUrl;
    }

    public function getReleaseDate(): \DateTimeImmutable
    {
        return $this->releaseDate;
    }

    public function setReleaseDate(\DateTimeImmutable $releaseDate): void
    {
        $this->releaseDate = $releaseDate;
    }

    public function getPublisher(): string
    {
        return $this->publisher;
    }

    public function setPublisher(string $publisher): void
    {
        $this->publisher = $publisher;
    }

    public function getDeveloper(): ?string
    {
        return $this->developer;
    }

    public function setDeveloper(?string $developer): void
    {
        $this->developer = $developer;
    }

    public function getProductType(): string
    {
        return $this->productType;
    }

    public function setProductType(string $productType): void
    {
        $this->productType = $productType;
    }
}