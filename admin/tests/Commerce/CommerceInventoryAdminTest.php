<?php

declare(strict_types=1);

namespace App\Tests\Commerce;

use App\Repository\Catalog\ProductRepository;
use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Catalog\CatalogFacets;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Marketplace\Persistence\Inventory\DigitalKeyStockCounter;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class CommerceInventoryAdminTest extends WebTestCase
{
    private function login($client, string $email, string $password): void
    {
        $crawler = $client->request('GET', '/login');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[email]' => $email,
            'login_form[password]' => $password,
        ]);
        $client->submit($form);
        self::assertResponseRedirects();
        $client->followRedirect();
    }

    public function testImportEncryptedKeysRequiresAdminRole(): void
    {
        $client = static::createClient();
        AdminDatabasePreparer::prepare($client->getKernel(), force: true);
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'inventory@example.test', 'valid-password-1', AdminRole::ADMIN);

        $product = new Product(Uuid::v7());
        $product->setTitle('Inventory Test Product');
        $product->setDescription('x');
        $product->setThumbnailUrl('https://example.test/t.webp');
        $product->setFullCoverUrl('https://example.test/f.webp');
        $product->setPlatform(CatalogFacets::PLATFORMS[0]);
        $product->setRegion(CatalogFacets::REGIONS[0]);
        $product->setGenre(CatalogFacets::GENRES[0]);
        $product->setPublisher('Pub');
        $offer = new Offer(Uuid::v7(), $product);
        $offer->setSellerName('Seller');
        $offer->setPriceCents(999);
        $offer->setAvailability(OfferAvailability::OUT_OF_STOCK);
        $product->addOffer($offer);
        $em->persist($product);
        $em->flush();

        $this->login($client, 'inventory@example.test', 'valid-password-1');
        $crawler = $client->request('GET', '/commerce/inventory/offer/'.$offer->getId());
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Import and encrypt')->form();
        $form['digital_key_import_form[plaintextKeys]'] = "KEY-ONE\nKEY-TWO";
        $client->submit($form);
        self::assertResponseRedirects();

        /** @var DigitalKeyStockCounter $stock */
        $stock = static::getContainer()->get(DigitalKeyStockCounter::class);
        self::assertSame(2, $stock->countAvailableForOffer($offer->getId()));

        $em->clear();
        $reloaded = $em->getRepository(Offer::class)->find($offer->getId());
        self::assertNotNull($reloaded);
        self::assertSame(OfferAvailability::IN_STOCK, $reloaded->getAvailability());

        $client->request('GET', '/commerce/inventory');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('tbody', 'Inventory Test Product');
    }
}