<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\AdminUser;
use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminPostgresTest extends WebTestCase
{
    public function testMigrationTableIsIsolatedAndLoginWorks(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $email = 'pg-admin@example.test';
        $existing = $em->getRepository(AdminUser::class)->findOneBy(['email' => $email]);
        if (!$existing instanceof AdminUser) {
            AdminUserFactory::create($em, $hasher, $email, 'valid-password-1', AdminRole::SUPER_ADMIN);
        }

        $historyTable = $em->getConnection()->fetchOne(
            "SELECT to_regclass('public.doctrine_migration_versions_admin')",
        );
        self::assertNotFalse($historyTable);
        self::assertNotNull($historyTable);

        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => $email,
            'login_form[password]' => 'valid-password-1',
        ]);
        $client->submit($form);
        self::assertResponseRedirects('/dashboard');
    }
}