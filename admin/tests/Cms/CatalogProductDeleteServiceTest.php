<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Repository\Catalog\ProductRepository;
use App\Service\Catalog\CatalogProductService;
use App\Tests\Support\AdminDatabasePreparer;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class CatalogProductDeleteServiceTest extends KernelTestCase
{
    public function testDeleteRemovesRow(): void
    {
        self::bootKernel();
        AdminDatabasePreparer::prepare(static::$kernel);

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        /** @var CatalogProductService $service */
        $service = self::getContainer()->get(CatalogProductService::class);
        /** @var ProductRepository $repo */
        $repo = self::getContainer()->get(ProductRepository::class);

        $product = new Product(Uuid::v7());
        $product->setTitle('Service delete probe');
        $product->setDescription('Probe');
        $product->setThumbnailUrl('https://media.example.test/x.webp');
        $product->setFullCoverUrl('https://media.example.test/y.webp');
        $product->setPlatform('pc');
        $product->setRegion('global');
        $product->setGenre('action');
        $product->setPublisher('Pub');
        $product->addOffer(new Offer(Uuid::v7(), $product));
        $product->getOffers()->first()->setSellerName('S');
        $product->getOffers()->first()->setPriceCents(100);
        $product->getOffers()->first()->setAvailability('in_stock');

        $service->save($product, true);
        $id = $product->getId();

        $service->delete($product);
        $em->clear();

        self::assertNull($repo->find($id));
    }
}