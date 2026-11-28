<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Inventory;

use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Marketplace\Persistence\Entity\Order\OrderLine;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'inventory_digital_key')]
class DigitalKey
{
    public const STATE_AVAILABLE = 'available';
    public const STATE_RESERVED = 'reserved';
    public const STATE_ALLOCATED = 'allocated';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(type: 'uuid')]
    private Uuid $offerId;

    #[ORM\Column(type: 'text')]
    private string $ciphertext;

    #[ORM\Column(length: 64)]
    private string $nonce;

    #[ORM\Column]
    private int $keyVersion;

    #[ORM\Column(length: 32)]
    private string $state;

    #[ORM\ManyToOne(targetEntity: CommerceOrder::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?CommerceOrder $reservedOrder = null;

    #[ORM\ManyToOne(targetEntity: OrderLine::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?OrderLine $orderLine = null;

    public function __construct(Uuid $id, Uuid $offerId, string $ciphertext, string $nonce, int $keyVersion)
    {
        $this->id = $id;
        $this->offerId = $offerId;
        $this->ciphertext = $ciphertext;
        $this->nonce = $nonce;
        $this->keyVersion = $keyVersion;
        $this->state = self::STATE_AVAILABLE;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getOfferId(): Uuid
    {
        return $this->offerId;
    }

    public function getCiphertext(): string
    {
        return $this->ciphertext;
    }

    public function getNonce(): string
    {
        return $this->nonce;
    }

    public function getKeyVersion(): int
    {
        return $this->keyVersion;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): void
    {
        $this->state = $state;
    }

    public function getReservedOrder(): ?CommerceOrder
    {
        return $this->reservedOrder;
    }

    public function setReservedOrder(?CommerceOrder $reservedOrder): void
    {
        $this->reservedOrder = $reservedOrder;
    }

    public function getOrderLine(): ?OrderLine
    {
        return $this->orderLine;
    }

    public function setOrderLine(?OrderLine $orderLine): void
    {
        $this->orderLine = $orderLine;
    }
}