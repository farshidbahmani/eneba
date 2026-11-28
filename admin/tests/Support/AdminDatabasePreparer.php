<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Marketplace\Persistence\Cms\SettingDefaults;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\HttpKernel\KernelInterface;

final class AdminDatabasePreparer
{
    public static function prepare(KernelInterface $kernel, bool $force = false): void
    {
        static $ready = false;
        if ($ready && !$force) {
            return;
        }

        $application = new Application($kernel);
        $application->setAutoExit(false);

        $application->run(new ArrayInput(['command' => 'doctrine:migrations:migrate', '--no-interaction' => true]), new NullOutput());

        if ($force) {
            $connection = $kernel->getContainer()->get('doctrine')->getConnection();
            $connection->executeStatement("DELETE FROM admin_user WHERE email LIKE '%@example.test'");
            foreach (SettingDefaults::allByKey() as $key => $value) {
                $connection->executeStatement(
                    'UPDATE setting SET value = :value::jsonb, updated_at = NOW() WHERE "key" = :key',
                    ['value' => json_encode($value, \JSON_THROW_ON_ERROR), 'key' => $key],
                );
            }
        }

        $ready = true;
    }
}