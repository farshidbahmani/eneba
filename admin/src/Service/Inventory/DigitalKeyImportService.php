<?php

declare(strict_types=1);

namespace App\Service\Inventory;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Inventory\DigitalKey;
use Marketplace\Persistence\Inventory\DigitalKeyEncryption;
use Marketplace\Persistence\Inventory\DigitalKeyStockCounter;
use Symfony\Component\Uid\Uuid;

final class DigitalKeyImportService
{
    private const MAX_LINES = 500;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DigitalKeyEncryption $encryption,
        private readonly DigitalKeyStockCounter $stockCounter,
        private readonly OfferAvailabilitySyncService $availabilitySync,
    ) {
    }

    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importPlaintextKeys(Offer $offer, string $raw): array
    {
        $lines = preg_split('/\R/', $raw) ?: [];
        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($lines as $index => $line) {
            if ($imported >= self::MAX_LINES) {
                $errors[] = 'Import capped at '.self::MAX_LINES.' keys per request.';
                break;
            }

            $plaintext = trim($line);
            if ($plaintext === '') {
                continue;
            }

            if (mb_strlen($plaintext) > 512) {
                $errors[] = 'Line '.($index + 1).': key exceeds 512 characters.';
                ++$skipped;
                continue;
            }

            $encrypted = $this->encryption->encrypt($plaintext);
            $key = new DigitalKey(
                Uuid::v4(),
                $offer->getId(),
                $encrypted['ciphertext'],
                $encrypted['nonce'],
                $encrypted['keyVersion'],
            );
            $this->entityManager->persist($key);
            ++$imported;
        }

        if ($imported > 0) {
            $this->entityManager->flush();
            $this->availabilitySync->syncOffer($offer);
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /** @return array{available: int, reserved: int, allocated: int} */
    public function stockSummary(Offer $offer): array
    {
        return $this->stockCounter->summaryForOffer($offer->getId());
    }
}