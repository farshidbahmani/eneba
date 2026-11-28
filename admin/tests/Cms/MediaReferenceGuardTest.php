<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Service\Cms\SiteSettingsRepository;
use App\Service\Media\MediaReferenceGuard;
use App\Tests\Support\AdminDatabasePreparer;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;

final class MediaReferenceGuardTest extends KernelTestCase
{
    protected function setUp(): void
    {
        self::bootKernel();
        AdminDatabasePreparer::prepare(static::$kernel, force: true);
    }

    public function testBlocksDeleteWhenLogoReferencesAsset(): void
    {
        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $guard = self::getContainer()->get(MediaReferenceGuard::class);

        $storageKey = 'test/'.Uuid::v4()->toRfc4122().'.png';
        $asset = new MediaAsset(Uuid::v4(), $storageKey, 'logo.png', 'image/png', 100);
        $em->persist($asset);

        /** @var SiteSettingsRepository $settingsRepo */
        $settingsRepo = self::getContainer()->get(SiteSettingsRepository::class);
        $settings = $settingsRepo->getSingleton();
        $settings->setLogo($asset);
        $em->flush();

        self::assertFalse($guard->canDelete($asset));
        self::assertStringContainsString('logo', strtolower($guard->referenceReasons($asset)[0]));

        $settings->setLogo(null);
        $em->remove($asset);
        $em->flush();
    }
}