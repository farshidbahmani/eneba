<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Canonical admin RBAC roles (server-enforced).
 */
final class AdminRole
{
    public const SUPER_ADMIN = 'ROLE_SUPER_ADMIN';
    public const ADMIN = 'ROLE_ADMIN';
    public const CONTENT_MANAGER = 'ROLE_CONTENT_MANAGER';
    public const SEO_MANAGER = 'ROLE_SEO_MANAGER';

    /** @var list<string> */
    public const ASSIGNABLE = [
        self::SUPER_ADMIN,
        self::ADMIN,
        self::CONTENT_MANAGER,
        self::SEO_MANAGER,
    ];

    private function __construct()
    {
    }
}