<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Tests\Support\DatabasePreparer;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Storefront\NavigationItem;
use Marketplace\Persistence\Entity\Storefront\StorefrontShellCacheMeta;
use Marketplace\Persistence\Storefront\NavigationLinkKinds;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class StorefrontShellNavigationTest extends WebTestCase
{
    public function testShellIncludesRevisionAndHidesDisabledItems(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('GET', '/api/v1/storefront/shell/revision');
        self::assertResponseIsSuccessful();
        $revPayload = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('revision', $revPayload);

        $client->request('GET', '/api/v1/storefront/shell');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('no-store', (string) $client->getResponse()->headers->get('Cache-Control'));
        $shell = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($revPayload['revision'], $shell['revision']);

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $hidden = new NavigationItem(Uuid::v7());
        $hidden->setLabel('Hidden fixture');
        $hidden->setLinkKind(NavigationLinkKinds::SPA_ROUTE);
        $hidden->setHref('/hidden');
        $hidden->setVisible(false);
        $hidden->setSortOrder(999);
        $em->persist($hidden);
        $em->flush();

        $newRevision = $this->bumpShellCacheRevision($em);
        self::assertGreaterThan($shell['revision'], $newRevision);

        $client->request('GET', '/api/v1/storefront/shell');
        $updated = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($newRevision, $updated['revision']);
        foreach ($updated['navigation'] as $item) {
            self::assertNotSame('Hidden fixture', $item['label']);
        }
    }

    public function testExternalLinkExposesOpenInNewTab(): void
    {
        $kernel = self::bootKernel();
        DatabasePreparer::prepare($kernel, force: true);
        $kernel->shutdown();
        self::ensureKernelShutdown();

        $client = static::createClient();
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $external = new NavigationItem(Uuid::v7());
        $external->setLabel('Partner');
        $external->setLinkKind(NavigationLinkKinds::EXTERNAL);
        $external->setHref('https://example.test/partner');
        $external->setVisible(true);
        $external->setSortOrder(500);
        $em->persist($external);
        $em->flush();

        $this->bumpShellCacheRevision($em);

        $client->request('GET', '/api/v1/storefront/shell');
        $shell = json_decode($client->getResponse()->getContent() ?: '', true, 512, JSON_THROW_ON_ERROR);

        $partner = null;
        foreach ($shell['navigation'] as $item) {
            if ($item['label'] === 'Partner') {
                $partner = $item;
                break;
            }
        }
        self::assertNotNull($partner);
        self::assertSame('external', $partner['linkKind']);
        self::assertTrue($partner['openInNewTab'] ?? false);
    }

    private function bumpShellCacheRevision(EntityManagerInterface $em): int
    {
        $id = Uuid::fromString(StorefrontShellCacheMeta::SINGLETON_ID);
        $meta = $em->find(StorefrontShellCacheMeta::class, $id);
        if (!$meta instanceof StorefrontShellCacheMeta) {
            $meta = new StorefrontShellCacheMeta($id);
            $em->persist($meta);
        }
        $meta->bump();
        $em->flush();

        return $meta->getRevision();
    }
}