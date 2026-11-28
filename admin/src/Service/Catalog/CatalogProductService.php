<?php

declare(strict_types=1);

namespace App\Service\Catalog;

use App\Repository\Catalog\ProductRepository;
use App\Validator\CatalogProductValidator;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Component\Uid\Uuid;

final class CatalogProductService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductRepository $products,
        private readonly CatalogProductValidator $validator,
    ) {
    }

    /** @return list<Product> */
    public function allOrderedByTitle(): array
    {
        return $this->products->findAllOrderedByTitle();
    }

  /** @return array{ok: true, product: Product}|array{ok: false, errors: list<string>} */
    public function save(Product $product, bool $isCreate): array
    {
        $this->ensureOfferIds($product, $isCreate);

        $errors = $this->validator->validate($product);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return ['ok' => true, 'product' => $product];
    }

    public function delete(Product $product): void
    {
        $this->entityManager->remove($product);
        $this->entityManager->flush();
    }

    /** @param array<string, mixed> $data */
    public function applyWritePayload(Product $product, array $data, bool $isCreate): void
    {
        if (isset($data['title']) && \is_string($data['title'])) {
            $product->setTitle($data['title']);
        }
        if (isset($data['description']) && \is_string($data['description'])) {
            $product->setDescription($data['description']);
        }
        if (isset($data['thumbnailUrl']) && \is_string($data['thumbnailUrl'])) {
            $product->setThumbnailUrl($data['thumbnailUrl']);
        }
        if (isset($data['fullCoverUrl']) && \is_string($data['fullCoverUrl'])) {
            $product->setFullCoverUrl($data['fullCoverUrl']);
        }
        if (isset($data['platform']) && \is_string($data['platform'])) {
            $product->setPlatform($data['platform']);
        }
        if (isset($data['region']) && \is_string($data['region'])) {
            $product->setRegion($data['region']);
        }
        if (isset($data['genre']) && \is_string($data['genre'])) {
            $product->setGenre($data['genre']);
        }
        if (isset($data['productType']) && \is_string($data['productType'])) {
            $product->setProductType($data['productType']);
        }
        if (isset($data['publisher']) && \is_string($data['publisher'])) {
            $product->setPublisher($data['publisher']);
        }
        if (\array_key_exists('developer', $data)) {
            $product->setDeveloper(\is_string($data['developer']) && $data['developer'] !== '' ? $data['developer'] : null);
        }
        if (isset($data['salesCount']) && is_numeric($data['salesCount'])) {
            $product->setSalesCount((int) $data['salesCount']);
        }
        if (isset($data['isDeal']) && \is_bool($data['isDeal'])) {
            $product->setIsDeal($data['isDeal']);
        }
        if (\array_key_exists('referencePriceCents', $data)) {
            if ($data['referencePriceCents'] === null) {
                $product->setReferencePriceCents(null);
            } elseif (is_numeric($data['referencePriceCents'])) {
                $product->setReferencePriceCents((int) $data['referencePriceCents']);
            }
        }
        if (isset($data['releaseDate']) && \is_string($data['releaseDate']) && $data['releaseDate'] !== '') {
            $product->setReleaseDate(new \DateTimeImmutable($data['releaseDate']));
        }

        if (isset($data['offers']) && \is_array($data['offers']) && $isCreate) {
            foreach ($data['offers'] as $row) {
                if (!\is_array($row)) {
                    continue;
                }
                $offerId = isset($row['offerId']) && \is_string($row['offerId'])
                    ? Uuid::fromString($row['offerId'])
                    : Uuid::v7();
                $offer = new Offer($offerId, $product);
                $this->applyOfferRow($offer, $row);
                $product->addOffer($offer);
            }
        }

        if (isset($data['offers']) && \is_array($data['offers']) && !$isCreate) {
            $this->replaceOffersFromPayload($product, $data['offers']);
        }
    }

    /** @param list<array<string, mixed>> $rows */
    private function replaceOffersFromPayload(Product $product, array $rows): void
    {
        $wanted = [];
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $id = isset($row['offerId']) && \is_string($row['offerId']) ? $row['offerId'] : null;
            if ($id !== null) {
                $wanted[$id] = $row;
            }
        }

        foreach ($product->getOffers()->toArray() as $existing) {
            $key = $existing->getId()->toRfc4122();
            if (!isset($wanted[$key])) {
                $product->removeOffer($existing);
                $this->entityManager->remove($existing);
            }
        }

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            if (isset($row['offerId']) && \is_string($row['offerId'])) {
                $id = Uuid::fromString($row['offerId']);
                $found = null;
                foreach ($product->getOffers() as $offer) {
                    if ($offer->getId()->equals($id)) {
                        $found = $offer;
                        break;
                    }
                }
                if ($found !== null) {
                    $this->applyOfferRow($found, $row);

                    continue;
                }
            }
            $offer = new Offer(Uuid::v7(), $product);
            $this->applyOfferRow($offer, $row);
            $product->addOffer($offer);
        }
    }

    /** @param array<string, mixed> $row */
    private function applyOfferRow(Offer $offer, array $row): void
    {
        if (isset($row['sellerName']) && \is_string($row['sellerName'])) {
            $offer->setSellerName($row['sellerName']);
        }
        if (isset($row['priceCents']) && is_numeric($row['priceCents'])) {
            $offer->setPriceCents((int) $row['priceCents']);
        }
        if (isset($row['availability']) && \is_string($row['availability'])) {
            $offer->setAvailability($row['availability']);
        }
    }

    private function ensureOfferIds(Product $product, bool $isCreate): void
    {
        foreach ($product->getOffers() as $offer) {
            if ($isCreate && !$product->getOffers()->contains($offer)) {
                $product->addOffer($offer);
            }
            $offer->setProduct($product);
        }
    }
}