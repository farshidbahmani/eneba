<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Order\Application\OrderFulfillmentService;
use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Marketplace\Persistence\Entity\Order\OrderLine;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class OrderFulfillmentRaceTest extends KernelTestCase
{
    public function testReleaseDoesNotRevertFulfilledOrderOrAllocatedKeys(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(self::$kernel, force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);

        CommerceTestInventory::insertOfferKeys(
            $em,
            TestEncryption::digitalKeyEncryption(self::$kernel),
            CommerceTestInventory::fixtureDemoOfferId(),
            1,
        );

        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('fulfill-guard+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('hash');
        $em->persist($buyer);

        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'fulfilled',
            'succeeded',
            'fulfilled',
            1000,
            new \DateTimeImmutable(),
        );
        $line = new OrderLine(
            Uuid::v4(),
            CommerceTestInventory::fixtureDemoOfferId(),
            Uuid::v4(),
            'Demo',
            'pc',
            'global',
            'action',
            'Seller',
            'https://example.test/thumb.png',
            1,
            1000,
            1000,
        );
        $order->addLine($line);
        $em->persist($order);

        /** @var DigitalKey $key */
        $key = $em->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $key->setState(DigitalKey::STATE_ALLOCATED);
        $key->setOrderLine($line);
        $em->flush();

        /** @var OrderFulfillmentService $fulfillment */
        $fulfillment = self::getContainer()->get(OrderFulfillmentService::class);
        $fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled');

        $em->refresh($order);
        $em->refresh($key);
        self::assertSame('fulfilled', $order->getStatus());
        self::assertSame(DigitalKey::STATE_ALLOCATED, $key->getState());
    }

    public function testReleaseSkipsWhenPaymentAlreadySucceeded(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(self::$kernel, force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);

        CommerceTestInventory::insertOfferKeys(
            $em,
            TestEncryption::digitalKeyEncryption(self::$kernel),
            CommerceTestInventory::fixtureDemoOfferId(),
            1,
        );

        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('paid-guard+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('hash');
        $em->persist($buyer);

        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'pending_payment',
            'succeeded',
            'pending',
            1000,
            new \DateTimeImmutable(),
        );
        $line = new OrderLine(
            Uuid::v4(),
            CommerceTestInventory::fixtureDemoOfferId(),
            Uuid::v4(),
            'Demo',
            'pc',
            'global',
            'action',
            'Seller',
            'https://example.test/thumb.png',
            1,
            1000,
            1000,
        );
        $order->addLine($line);
        $em->persist($order);

        /** @var DigitalKey $key */
        $key = $em->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $key->setState(DigitalKey::STATE_RESERVED);
        $key->setReservedOrder($order);
        $em->flush();

        /** @var OrderFulfillmentService $fulfillment */
        $fulfillment = self::getContainer()->get(OrderFulfillmentService::class);
        $fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled');

        $em->refresh($order);
        $em->refresh($key);
        self::assertSame('pending_payment', $order->getStatus());
        self::assertSame(DigitalKey::STATE_RESERVED, $key->getState());
    }

    public function testLateAllocateOnCancelledOrderMarksInventoryConflict(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(self::$kernel, force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);

        CommerceTestInventory::insertOfferKeys(
            $em,
            TestEncryption::digitalKeyEncryption(self::$kernel),
            CommerceTestInventory::fixtureDemoOfferId(),
            1,
        );

        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('cancel-late+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('hash');
        $em->persist($buyer);

        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'pending_payment',
            'pending',
            'pending',
            1000,
            new \DateTimeImmutable(),
        );
        $line = new OrderLine(
            Uuid::v4(),
            CommerceTestInventory::fixtureDemoOfferId(),
            Uuid::v4(),
            'Demo',
            'pc',
            'global',
            'action',
            'Seller',
            'https://example.test/thumb.png',
            1,
            1000,
            1000,
        );
        $order->addLine($line);
        $em->persist($order);

        /** @var DigitalKey $key */
        $key = $em->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $key->setState(DigitalKey::STATE_RESERVED);
        $key->setReservedOrder($order);
        $em->flush();

        /** @var OrderFulfillmentService $fulfillment */
        $fulfillment = self::getContainer()->get(OrderFulfillmentService::class);
        $fulfillment->releaseOnPaymentFailure($order, 'cancelled', 'cancelled');
        $em->refresh($order);
        self::assertSame('cancelled', $order->getStatus());

        $fulfillment->allocateOnPaymentSuccess($order);
        $em->refresh($order);
        self::assertSame('inventory_conflict', $order->getStatus());
        self::assertSame('succeeded', $order->getPaymentStatus());
        self::assertSame('failed', $order->getFulfillmentStatus());
    }
}