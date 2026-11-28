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
#[ORM\Table(name: 'order_cart')]
class Cart
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Buyer::class)]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Buyer $buyer = null;

    #[ORM\Column(length: 128, nullable: true)]
    private ?string $sessionKey = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, CartLine> */
    #[ORM\OneToMany(targetEntity: CartLine::class, mappedBy: 'cart', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lines;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
        $this->lines = new ArrayCollection();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getBuyer(): ?Buyer
    {
        return $this->buyer;
    }

    public function setBuyer(?Buyer $buyer): void
    {
        $this->buyer = $buyer;
        $this->touch();
    }

    public function getSessionKey(): ?string
    {
        return $this->sessionKey;
    }

    public function setSessionKey(?string $sessionKey): void
    {
        $this->sessionKey = $sessionKey;
        $this->touch();
    }

    /** @return Collection<int, CartLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    public function findLineByOfferId(Uuid $offerId): ?CartLine
    {
        foreach ($this->lines as $line) {
            if ($line->getOfferId()->equals($offerId)) {
                return $line;
            }
        }

        return null;
    }

    public function addLine(CartLine $line): void
    {
        if (!$this->lines->contains($line)) {
            $this->lines->add($line);
            $line->setCart($this);
            $this->touch();
        }
    }

    public function removeLine(CartLine $line): void
    {
        $this->lines->removeElement($line);
        $this->touch();
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}