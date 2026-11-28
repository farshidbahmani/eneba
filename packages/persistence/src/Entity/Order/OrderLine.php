<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Order;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'commerce_order_line')]
class OrderLine
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: CommerceOrder::class, inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommerceOrder $order;

    #[ORM\Column(type: 'uuid')]
    private Uuid $offerId;

    #[ORM\Column(type: 'uuid')]
    private Uuid $productId;

    #[ORM\Column(length: 255)]
    private string $productTitle;

    #[ORM\Column(length: 32)]
    private string $platform;

    #[ORM\Column(length: 32)]
    private string $region;

    #[ORM\Column(length: 32)]
    private string $genre;

    #[ORM\Column(length: 255)]
    private string $sellerName;

    #[ORM\Column(length: 512)]
    private string $thumbnailUrl;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column]
    private int $unitPriceCents;

    #[ORM\Column]
    private int $lineTotalCents;

    public function __construct(
        Uuid $id,
        Uuid $offerId,
        Uuid $productId,
        string $productTitle,
        string $platform,
        string $region,
        string $genre,
        string $sellerName,
        string $thumbnailUrl,
        int $quantity,
        int $unitPriceCents,
        int $lineTotalCents,
    ) {
        $this->id = $id;
        $this->offerId = $offerId;
        $this->productId = $productId;
        $this->productTitle = $productTitle;
        $this->platform = $platform;
        $this->region = $region;
        $this->genre = $genre;
        $this->sellerName = $sellerName;
        $this->thumbnailUrl = $thumbnailUrl;
        $this->quantity = $quantity;
        $this->unitPriceCents = $unitPriceCents;
        $this->lineTotalCents = $lineTotalCents;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOrder(): CommerceOrder
    {
        return $this->order;
    }

    public function setOrder(CommerceOrder $order): void
    {
        $this->order = $order;
    }

    public function getOfferId(): Uuid
    {
        return $this->offerId;
    }

    public function getProductId(): Uuid
    {
        return $this->productId;
    }

    public function getProductTitle(): string
    {
        return $this->productTitle;
    }

    public function getPlatform(): string
    {
        return $this->platform;
    }

    public function getRegion(): string
    {
        return $this->region;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getSellerName(): string
    {
        return $this->sellerName;
    }

    public function getThumbnailUrl(): string
    {
        return $this->thumbnailUrl;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPriceCents(): int
    {
        return $this->unitPriceCents;
    }

    public function getLineTotalCents(): int
    {
        return $this->lineTotalCents;
    }
}