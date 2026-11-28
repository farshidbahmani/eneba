<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Security\AdminRole;
use App\Service\Storefront\StorefrontShellCacheBumper;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class NavigationReorderTest extends WebTestCase
{
    public function testReorderRejectsIncompletePayload(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'reorder@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'reorder@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $client->request('GET', '/navigation');
        self::assertResponseIsSuccessful();
        $csrf = (string) $client->getCrawler()->filter('#admin-navigation-tree')->attr('data-csrf');

        $client->request(
            'POST',
            '/navigation/reorder',
            [],
            [],
            [
                'HTTP_X-CSRF-Token' => $csrf,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['items' => [['id' => 'f0000000-0000-4000-8000-000000000001', 'parentId' => null, 'sortOrder' => 0]]], JSON_THROW_ON_ERROR),
        );

        self::assertResponseStatusCodeSame(400);
    }

    public function testReorderBumpsShellRevision(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var StorefrontShellCacheBumper $bumper */
        $bumper = static::getContainer()->get(StorefrontShellCacheBumper::class);
        $before = $bumper->bump();

        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'reorder2@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'reorder2@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $client->request('GET', '/navigation');
        $csrf = (string) $client->getCrawler()->filter('#admin-navigation-tree')->attr('data-csrf');

        $items = [];
        $client->getCrawler()->filter('[data-id]')->each(function ($node) use (&$items): void {
            $parentUl = $node->ancestors()->filter('ul[data-parent-id]')->first();
            $parentId = $parentUl->count() > 0 ? (string) $parentUl->attr('data-parent-id') : null;
            $items[] = [
                'id' => (string) $node->attr('data-id'),
                'parentId' => $parentId,
                'sortOrder' => \count($items) * 10,
            ];
        });

        $client->request(
            'POST',
            '/navigation/reorder',
            [],
            [],
            [
                'HTTP_X-CSRF-Token' => $csrf,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode(['items' => $items], JSON_THROW_ON_ERROR),
        );

        self::assertResponseIsSuccessful();
        $after = (int) json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR)['revision'];
        self::assertGreaterThan($before, $after);
    }
}