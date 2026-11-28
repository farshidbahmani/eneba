<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Order;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'order_cart_line')]
class CartLine
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'lines')]
    #[ORM\JoinColumn(name: 'cart_id', nullable: false, onDelete: 'CASCADE')]
    private Cart $cart;

    #[ORM\Id]
    #[ORM\Column(type: 'uuid')]
    private Uuid $offerId;

    #[ORM\Column]
    private int $quantity;

    public function __construct(Cart $cart, Uuid $offerId, int $quantity)
    {
        $this->cart = $cart;
        $this->offerId = $offerId;
        $this->quantity = $quantity;
    }

    public function getCart(): Cart
    {
        return $this->cart;
    }

    public function setCart(Cart $cart): void
    {
        $this->cart = $cart;
    }

    public function getOfferId(): Uuid
    {
        return $this->offerId;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
        $this->cart->touch();
    }
}