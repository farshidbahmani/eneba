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

final class AuthenticationTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);
    }

    public function testLoginPageIsPublic(): void
    {
        $this->client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Marketplace Admin');
    }

    public function testAnonymousDashboardRedirectsToLogin(): void
    {
        $this->client->request('GET', '/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testSuccessfulLoginAndLogout(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        AdminUserFactory::create($em, $hasher, 'editor@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'editor@example.test',
            'login_form[password]' => 'valid-password-1',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/dashboard');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Dashboard');

        $this->client->request('GET', '/logout');
        self::assertResponseRedirects('/login');
    }

    public function testInvalidCredentialsShowLoginAgain(): void
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        AdminUserFactory::create($em, $hasher, 'editor@example.test', 'valid-password-1');

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'editor@example.test',
            'login_form[password]' => 'wrong-password-x',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }
}