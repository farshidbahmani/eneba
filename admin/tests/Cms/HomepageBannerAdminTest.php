<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class HomepageBannerAdminTest extends WebTestCase
{
    public function testContentManagerCanOpenBannerManagement(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'banner@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'banner@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $client->request('GET', '/homepage/banners');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Homepage banners');
        self::assertSelectorExists('a[href*="homepage/banners/new"]');

        $client->request('GET', '/homepage/banners/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Add homepage banner');
        self::assertSelectorExists('button[type="submit"]');
    }
}