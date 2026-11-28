<?php

declare(strict_types=1);

namespace App\Order\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\Cart;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

final class CartRepository
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function resolveCurrent(?Buyer $buyer): Cart
    {
        if ($buyer !== null) {
            return $this->findOrCreateForBuyer($buyer);
        }

        $session = $this->requestStack->getSession();
        $sessionKey = $session->getId();

        $cart = $this->entityManager->getRepository(Cart::class)->findOneBy([
            'sessionKey' => $sessionKey,
        ]);
        if ($cart !== null) {
            return $cart;
        }

        $cart = new Cart(Uuid::v4());
        $cart->setSessionKey($sessionKey);
        $this->entityManager->persist($cart);
        $this->entityManager->flush();

        return $cart;
    }

    public function findOrCreateForBuyer(Buyer $buyer): Cart
    {
        $cart = $this->entityManager->getRepository(Cart::class)->findOneBy([
            'buyer' => $buyer,
        ]);
        if ($cart !== null) {
            return $cart;
        }

        $cart = new Cart(Uuid::v4());
        $cart->setBuyer($buyer);
        $this->entityManager->persist($cart);
        $this->entityManager->flush();

        return $cart;
    }
}