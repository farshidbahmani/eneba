<?php

declare(strict_types=1);

namespace App\Identity\Application;

use Marketplace\Persistence\Entity\Identity\Buyer;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class BuyerAuthenticator
{
    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function login(Buyer $buyer): void
    {
        $token = new UsernamePasswordToken($buyer, 'main', $buyer->getRoles());
        $this->tokenStorage->setToken($token);

        $session = $this->requestStack->getSession();
        $session->set('_security_main', serialize($token));
        $session->migrate(true);
    }

    public function logout(): void
    {
        $this->tokenStorage->setToken(null);
        $session = $this->requestStack->getSession();
        $session->invalidate();
    }

    public function currentBuyer(): ?Buyer
    {
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();

        return $user instanceof Buyer ? $user : null;
    }
}