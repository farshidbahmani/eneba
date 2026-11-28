<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class NavigationAdminTest extends WebTestCase
{
    public function testContentManagerCanManageNavigation(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'nav@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'nav@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $client->request('GET', '/navigation');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Header navigation');

        $crawler = $client->request('GET', '/navigation/new');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Save item')->form([
            'navigation_item_form[label]' => 'Support',
            'navigation_item_form[linkKind]' => 'external',
            'navigation_item_form[href]' => 'https://example.test/support',
            'navigation_item_form[visible]' => true,
        ]);
        $client->submit($form);
        $client->followRedirect();
        self::assertSelectorTextContains('.admin-flash--success', 'created');
        self::assertStringContainsString('Support', (string) $client->getResponse()->getContent());
    }
}