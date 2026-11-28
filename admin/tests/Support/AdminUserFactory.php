<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\AdminUser;
use App\Security\AdminRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class AdminUserFactory
{
    public static function create(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $hasher,
        string $email,
        string $plainPassword,
        string $role = AdminRole::CONTENT_MANAGER,
    ): AdminUser {
        $user = new AdminUser(Uuid::v4(), $email);
        $user->setRoles([$role]);
        $user->setPassword($hasher->hashPassword($user, $plainPassword));
        $entityManager->persist($user);
        $entityManager->flush();

        return $user;
    }
}