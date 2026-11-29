<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Marketplace\Persistence\Inventory\DigitalKeyEncryption;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Symfony\Component\Uid\Uuid;

final class CommerceTestInventory
{
    public static function wipeOfferInventory(EntityManagerInterface $entityManager, Uuid $offerId): void
    {
        $entityManager->createQuery('DELETE FROM Marketplace\Persistence\Entity\Inventory\DigitalKey k WHERE k.offerId = :offerId')
            ->setParameter('offerId', $offerId, 'uuid')
            ->execute();
        $entityManager->flush();
    }

    public static function insertOfferKeys(
        EntityManagerInterface $entityManager,
        DigitalKeyEncryption $encryption,
        Uuid $offerId,
        int $count,
        string $plaintextPrefix = 'KEY-',
    ): void {
        self::wipeOfferInventory($entityManager, $offerId);
        $entityManager->clear();

        for ($i = 0; $i < $count; ++$i) {
            $encrypted = $encryption->encrypt($plaintextPrefix.$offerId->toRfc4122().'-'.$i);
            $key = new DigitalKey(
                Uuid::v4(),
                $offerId,
                $encrypted['ciphertext'],
                $encrypted['nonce'],
                $encrypted['keyVersion'],
            );
            $entityManager->persist($key);
        }

        $entityManager->flush();
    }

    public static function fixtureDemoOfferId(): Uuid
    {
        $productId = Uuid::fromString('11111111-1111-4111-8111-111111111111');

        return Uuid::v5($productId, 'offer');
    }
}