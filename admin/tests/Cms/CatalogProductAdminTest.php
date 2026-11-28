<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Repository\Catalog\ProductRepository;
use App\Security\AdminRole;
use App\Tests\Support\AdminDatabasePreparer;
use App\Tests\Support\AdminUserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Catalog\CatalogFacets;
use Marketplace\Persistence\Catalog\OfferAvailability;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class CatalogProductAdminTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        AdminUserFactory::create($em, $hasher, 'catalog@example.test', 'valid-password-1', AdminRole::CONTENT_MANAGER);
    }

    public function testFullProductCrudWorkflow(): void
    {
        $this->login('catalog@example.test', 'valid-password-1');

        $this->client->request('GET', '/catalog/products');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.admin-page-title', 'Products');

        $crawler = $this->client->request('GET', '/catalog/products/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Save product')->form();
        $form['product_form[title]'] = 'Automation Test Game';
        $form['product_form[description]'] = 'Created by CatalogProductAdminTest.';
        $form['product_form[productType]'] = CatalogFacets::PRODUCT_TYPE_GAME_KEY;
        $form['product_form[platform]'] = 'pc';
        $form['product_form[region]'] = 'global';
        $form['product_form[genre]'] = 'action';
        $form['product_form[thumbnailUrl]'] = 'https://media.example.test/covers/test-thumb.webp';
        $form['product_form[fullCoverUrl]'] = 'https://media.example.test/covers/test-full.webp';
        $form['product_form[releaseDate]'] = '2024-01-10';
        $form['product_form[publisher]'] = 'Test Publisher';
        $form['product_form[salesCount]'] = '42';
        $form['product_form[offers][0][sellerName]'] = 'QA Seller';
        $form['product_form[offers][0][priceCents]'] = '1599';
        $form['product_form[offers][0][availability]'] = OfferAvailability::IN_STOCK;

        $this->client->submit($form);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash--success');

        /** @var ProductRepository $repo */
        $repo = static::getContainer()->get(ProductRepository::class);
        $created = $repo->findOneBy(['title' => 'Automation Test Game']);
        self::assertNotNull($created);
        $productId = $created->getId()->toRfc4122();

        $this->client->request('GET', '/catalog/products/'.$productId.'/edit');
        self::assertResponseIsSuccessful();
        $crawler = $this->client->getCrawler();
        $editForm = $crawler->selectButton('Save product')->form();
        $editForm['product_form[title]'] = 'Automation Test Game (edited)';
        $this->client->submit($editForm);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash--success');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $updated = $repo->find($created->getId());
        self::assertNotNull($updated);
        self::assertSame('Automation Test Game (edited)', $updated->getTitle());

        $this->client->request('GET', '/api/catalog/products');
        self::assertResponseIsSuccessful();
        $listPayload = json_decode($this->client->getResponse()->getContent() ?: '', true);
        self::assertIsArray($listPayload);
        self::assertArrayHasKey('items', $listPayload);
        self::assertNotEmpty(array_filter(
            $listPayload['items'],
            static fn (array $row): bool => ($row['productId'] ?? '') === $productId,
        ));

        $crawler = $this->client->request('GET', '/catalog/products/'.$productId.'/edit');
        $deleteForm = $crawler->filter('form[action$="/delete"]')->form();
        self::assertStringContainsString($productId, $deleteForm->getUri());
        $this->client->submit($deleteForm);
        self::assertResponseRedirects('/catalog/products');
        $this->client->followRedirect();
        self::assertSelectorExists('.admin-flash--success');

        $em->clear();
        $rowCount = (int) $em->getConnection()->fetchOne(
            'SELECT COUNT(*) FROM catalog_product WHERE id = :id',
            ['id' => $productId],
        );
        self::assertSame(0, $rowCount, 'Product row should be removed after delete.');
    }

    private function login(string $email, string $password): void
    {
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->selectButton('Sign in')->form([
            'login_form[email]' => $email,
            'login_form[password]' => $password,
        ]));
        $this->client->followRedirect();
    }
}