<?php

declare(strict_types=1);

namespace App\Tests\Commerce;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CommerceOrdersAdminTest extends WebTestCase
{
    public function testAdminCanOpenOrdersAndBuyers(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare($client->getKernel(), force: true);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'orders@example.test', 'valid-password-1', AdminRole::ADMIN);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'orders@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $client->request('GET', '/commerce/orders');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Orders');

        $client->request('GET', '/commerce/buyers');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Buyers');
    }
}