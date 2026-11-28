<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Order;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'commerce_order')]
class CommerceOrder
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Buyer::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Buyer $buyer;

    #[ORM\Column(length: 32)]
    private string $status;

    #[ORM\Column(length: 32)]
    private string $paymentStatus;

    #[ORM\Column(length: 32)]
    private string $fulfillmentStatus;

    #[ORM\Column]
    private int $totalCents;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $placedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $reservationExpiresAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripePaymentIntentId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeClientSecret = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeCheckoutSessionId = null;

    /** @var Collection<int, OrderLine> */
    #[ORM\OneToMany(targetEntity: OrderLine::class, mappedBy: 'order', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lines;

    public function __construct(
        Uuid $id,
        Buyer $buyer,
        string $status,
        string $paymentStatus,
        string $fulfillmentStatus,
        int $totalCents,
        \DateTimeImmutable $placedAt,
    ) {
        $this->id = $id;
        $this->buyer = $buyer;
        $this->status = $status;
        $this->paymentStatus = $paymentStatus;
        $this->fulfillmentStatus = $fulfillmentStatus;
        $this->totalCents = $totalCents;
        $this->placedAt = $placedAt;
        $this->lines = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getBuyer(): Buyer
    {
        return $this->buyer;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getPaymentStatus(): string
    {
        return $this->paymentStatus;
    }

    public function setPaymentStatus(string $paymentStatus): void
    {
        $this->paymentStatus = $paymentStatus;
    }

    public function getFulfillmentStatus(): string
    {
        return $this->fulfillmentStatus;
    }

    public function setFulfillmentStatus(string $fulfillmentStatus): void
    {
        $this->fulfillmentStatus = $fulfillmentStatus;
    }

    public function getTotalCents(): int
    {
        return $this->totalCents;
    }

    public function getPlacedAt(): \DateTimeImmutable
    {
        return $this->placedAt;
    }

    public function getReservationExpiresAt(): ?\DateTimeImmutable
    {
        return $this->reservationExpiresAt;
    }

    public function setReservationExpiresAt(?\DateTimeImmutable $reservationExpiresAt): void
    {
        $this->reservationExpiresAt = $reservationExpiresAt;
    }

    public function getStripePaymentIntentId(): ?string
    {
        return $this->stripePaymentIntentId;
    }

    public function setStripePaymentIntentId(?string $stripePaymentIntentId): void
    {
        $this->stripePaymentIntentId = $stripePaymentIntentId;
    }

    public function getStripeClientSecret(): ?string
    {
        return $this->stripeClientSecret;
    }

    public function setStripeClientSecret(?string $stripeClientSecret): void
    {
        $this->stripeClientSecret = $stripeClientSecret;
    }

    public function getStripeCheckoutSessionId(): ?string
    {
        return $this->stripeCheckoutSessionId;
    }

    public function setStripeCheckoutSessionId(?string $stripeCheckoutSessionId): void
    {
        $this->stripeCheckoutSessionId = $stripeCheckoutSessionId;
    }

    /** @return Collection<int, OrderLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function addLine(OrderLine $line): void
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setOrder($this);
        }
    }
}