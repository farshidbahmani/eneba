<?php

declare(strict_types=1);

namespace App\Identity\Application;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class CsrfGuard
{
    private const TOKEN_ID = 'buyer_api';

    public function __construct(
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    public function issueToken(): string
    {
        return $this->csrfTokenManager->getToken(self::TOKEN_ID)->getValue();
    }

    public function isValid(Request $request): bool
    {
        $submitted = $request->headers->get('X-CSRF-Token');
        if (!\is_string($submitted) || $submitted === '') {
            return false;
        }

        return $this->csrfTokenManager->isTokenValid(new CsrfToken(self::TOKEN_ID, $submitted));
    }
}