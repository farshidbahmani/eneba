<?php

declare(strict_types=1);

namespace App\Tests\Commerce;

use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class OrderAdminLifecycleTest extends WebTestCase
{
    public function testAdminCanCancelPendingOrder(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare($client->getKernel(), force: true);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'order-life@example.test', 'valid-password-1', AdminRole::ADMIN);
        $orderId = $this->createPendingOrderForTest($em);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'order-life@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $crawler = $client->request('GET', '/commerce/orders/'.$orderId);
        self::assertResponseIsSuccessful();

        $token = $crawler->filter('form[action$="/cancel"] input[name="_token"]')->attr('value');
        $client->request('POST', '/commerce/orders/'.$orderId.'/cancel', ['_token' => $token]);
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('code', 'cancelled');
    }

    public function testAdminCanRemoveOrder(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare($client->getKernel(), force: true);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'order-del@example.test', 'valid-password-1', AdminRole::ADMIN);
        $orderId = $this->createPendingOrderForTest($em);

        $crawler = $client->request('GET', '/login');
        $client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => 'order-del@example.test',
            'login_form[password]' => 'valid-password-1',
        ]));
        $client->followRedirect();

        $crawler = $client->request('GET', '/commerce/orders/'.$orderId);
        $token = $crawler->filter('form[action$="/delete"] input[name="_token"]')->attr('value');
        $client->request('POST', '/commerce/orders/'.$orderId.'/delete', ['_token' => $token]);
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $client->request('GET', '/commerce/orders/'.$orderId);
        self::assertResponseStatusCodeSame(404);
    }

    private function createPendingOrderForTest(EntityManagerInterface $em): string
    {
        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('buyer+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('not-used');

        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'pending_payment',
            'pending',
            'pending',
            1500,
            new \DateTimeImmutable(),
        );

        $em->persist($buyer);
        $em->persist($order);
        $em->flush();

        return $order->getId()->toRfc4122();
    }
}