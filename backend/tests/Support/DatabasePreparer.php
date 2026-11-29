<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Payment\Application\TestStripePaymentGateway;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Process\Process;

final class DatabasePreparer
{
    public static function prepare(KernelInterface $kernel, bool $force = false): void
    {
        static $ready = false;

        TestStripePaymentGateway::resetRegisteredSessionsForTest();

        if ($ready && !$force) {
            return;
        }

        self::runAdminMigrations($kernel);

        $entityManager = $kernel->getContainer()->get('doctrine.orm.entity_manager');
        \assert($entityManager instanceof EntityManagerInterface);
        StorefrontTestFixtures::applyIdempotentBaseline($entityManager);
        CommerceTestInventory::wipeOfferInventory($entityManager, CommerceTestInventory::fixtureDemoOfferId());

        $ready = true;
    }

    private static function runAdminMigrations(KernelInterface $kernel): void
    {
        $adminDir = \dirname($kernel->getProjectDir()).\DIRECTORY_SEPARATOR.'admin';
        $console = $adminDir.\DIRECTORY_SEPARATOR.'bin'.\DIRECTORY_SEPARATOR.'console';

        $env = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL');
        $processEnv = \is_string($env) && $env !== '' ? ['DATABASE_URL' => $env] : [];

        $process = new Process(
            [PHP_BINARY, $console, 'doctrine:migrations:migrate', '--no-interaction'],
            $adminDir,
            $processEnv,
        );
        $process->mustRun();
    }
}