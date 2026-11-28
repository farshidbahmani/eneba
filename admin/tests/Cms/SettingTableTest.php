<?php

declare(strict_types=1);

namespace App\Tests\Cms;

use App\Tests\Support\AdminDatabasePreparer;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\SettingDefaults;
use Marketplace\Persistence\Entity\Cms\Setting;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SettingTableTest extends KernelTestCase
{
  protected static function getKernelClass(): string
  {
    return \App\Kernel::class;
  }

  public function testMigrationSeedsGeneralAndCloudflareSections(): void
  {
    self::bootKernel();
    AdminDatabasePreparer::prepare(static::$kernel, force: true);

    /** @var EntityManagerInterface $em */
    $em = self::getContainer()->get(EntityManagerInterface::class);

    $general = $em->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_GENERAL]);
    self::assertInstanceOf(Setting::class, $general);
    foreach (SettingDefaults::general() as $field => $expected) {
        self::assertSame($expected, $general->getValue()[$field] ?? null, $field);
    }

    $r2 = $em->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_CLOUDFLARE_R2]);
    self::assertInstanceOf(Setting::class, $r2);
    foreach (SettingDefaults::cloudflareR2() as $field => $expected) {
        self::assertSame($expected, $r2->getValue()[$field] ?? null, $field);
    }
  }
}