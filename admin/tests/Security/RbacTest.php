<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class RbacTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);
    }

    public function testSeoManagerCannotAccessSystemArea(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        AdminUserFactory::create($em, $hasher, 'seo@example.test', 'valid-password-1', AdminRole::SEO_MANAGER);

        $this->logIn('seo@example.test', 'valid-password-1');
        $this->client->request('GET', '/system');

        self::assertResponseStatusCodeSame(403);
    }

    public function testContentManagerCannotAccessCommerceInventory(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        AdminUserFactory::create($em, $hasher, 'commerce-cm@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $this->logIn('commerce-cm@example.test', 'valid-password-1');
        $this->client->request('GET', '/commerce/inventory');

        self::assertResponseStatusCodeSame(403);
    }

    public function testSuperAdminCanAccessSystemArea(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        AdminUserFactory::create($em, $hasher, 'super@example.test', 'valid-password-1', AdminRole::SUPER_ADMIN);

        $this->logIn('super@example.test', 'valid-password-1');
        $this->client->request('GET', '/system');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'System');
    }

    private function logIn(string $email, string $password): void
    {
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => $email,
            'login_form[password]' => $password,
        ]);
        $this->client->submit($form);
        $this->client->followRedirect();
    }
}