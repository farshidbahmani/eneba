<?php

declare(strict_types=1);

namespace App\Tests\Order;

use App\Order\Application\ReservationExpirationService;
use App\Tests\Support\CommerceTestInventory;
use App\Tests\Support\DatabasePreparer;
use App\Tests\Support\TestEncryption;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Identity\Buyer;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Entity\Order\CommerceOrder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class ReservationExpirationTest extends KernelTestCase
{
    public function testExpiresPendingPaymentAndReleasesKeys(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(self::$kernel, force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        \assert($em instanceof EntityManagerInterface);

        CommerceTestInventory::insertOfferKeys(
            $em,
            TestEncryption::digitalKeyEncryption(self::$kernel),
            CommerceTestInventory::fixtureDemoOfferId(),
            2,
        );

        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('expire-test+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('hash');
        $em->persist($buyer);
        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'pending_payment',
            'pending',
            'pending',
            1000,
            new \DateTimeImmutable('-30 minutes'),
        );
        $order->setReservationExpiresAt(new \DateTimeImmutable('-5 minutes'));
        $em->persist($order);
        $em->flush();

        $offerId = CommerceTestInventory::fixtureDemoOfferId();
        /** @var DigitalKey $key */
        $key = $em->createQueryBuilder()
            ->select('k')
            ->from(DigitalKey::class, 'k')
            ->where('k.offerId = :offerId')
            ->setParameter('offerId', $offerId, 'uuid')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $key->setState(DigitalKey::STATE_RESERVED);
        $key->setReservedOrder($order);
        $em->flush();

        /** @var ReservationExpirationService $expiration */
        $expiration = self::getContainer()->get(ReservationExpirationService::class);
        self::assertTrue($expiration->expireOrderIfDue($order->getId()));

        $em->refresh($order);
        $em->refresh($key);
        self::assertSame('expired', $order->getStatus());
        self::assertSame(DigitalKey::STATE_AVAILABLE, $key->getState());
        self::assertNull($key->getReservedOrder());
    }

    public function testDoesNotExpireFulfilledOrder(): void
    {
        self::bootKernel();
        DatabasePreparer::prepare(self::$kernel, force: true);
        $em = self::getContainer()->get('doctrine')->getManager();
        $buyer = new Buyer(Uuid::v4());
        $buyer->setEmail('fulfilled-test+'.bin2hex(random_bytes(4)).'@example.test');
        $buyer->setPassword('hash');
        $em->persist($buyer);
        $order = new CommerceOrder(
            Uuid::v4(),
            $buyer,
            'fulfilled',
            'succeeded',
            'fulfilled',
            1000,
            new \DateTimeImmutable('-1 hour'),
        );
        $order->setReservationExpiresAt(new \DateTimeImmutable('-30 minutes'));
        $em->persist($order);
        $em->flush();

        /** @var ReservationExpirationService $expiration */
        $expiration = self::getContainer()->get(ReservationExpirationService::class);
        self::assertFalse($expiration->expireOrderIfDue($order->getId()));

        $em->refresh($order);
        self::assertSame('fulfilled', $order->getStatus());
    }
}