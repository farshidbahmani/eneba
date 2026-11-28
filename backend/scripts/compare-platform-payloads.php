<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

/**
 * @return array<string, mixed>
 */
function fetch(string $databaseUrl): array
{
    $_ENV['DATABASE_URL'] = $databaseUrl;
    $_SERVER['DATABASE_URL'] = $databaseUrl;
    putenv('DATABASE_URL='.$databaseUrl);

    $kernel = new App\Kernel('test', true);
    $kernel->boot();
    $kernel->getContainer()->get('doctrine')->resetManager();
    $kernel->boot();
    $application = new Symfony\Bundle\FrameworkBundle\Console\Application($kernel);
    $application->setAutoExit(false);
    $application->run(new Symfony\Component\Console\Input\ArrayInput([
        'command' => 'doctrine:schema:drop', '--force' => true, '--no-interaction' => true,
    ]), new Symfony\Component\Console\Output\NullOutput());

    if (str_starts_with($databaseUrl, 'postgresql:')) {
        $application->run(new Symfony\Component\Console\Input\ArrayInput([
            'command' => 'doctrine:migrations:migrate', '--no-interaction' => true,
        ]), new Symfony\Component\Console\Output\NullOutput());
    } else {
        $application->run(new Symfony\Component\Console\Input\ArrayInput([
            'command' => 'doctrine:schema:create', '--no-interaction' => true,
        ]), new Symfony\Component\Console\Output\NullOutput());
    }

    $container = $kernel->getContainer();
    if ($container->has('test.service_container')) {
        $container = $container->get('test.service_container');
    }

    $em = $container->get('doctrine.orm.entity_manager');
    \assert($em instanceof Doctrine\ORM\EntityManagerInterface);
    App\Tests\Support\StorefrontTestFixtures::applyIdempotentBaseline($em);

    $shell = $container->get(App\Discovery\Application\StorefrontShellProvider::class)->getShell();
    $homepage = $container->get(App\Discovery\Application\HomepageProvider::class)->getHomepage();
    $kernel->shutdown();

    return ['shell' => $shell, 'homepage' => $homepage];
}

$isolatedPg = getenv('COMPARE_USE_PG') === '1';
if (!$isolatedPg) {
    fwrite(STDERR, "Set COMPARE_USE_PG=1 to run (drops/recreates schema on DATABASE_URL).\n");
    exit(2);
}

$sqlite = fetch('sqlite:///'.str_replace('\\', '/', dirname(__DIR__).'/var/compare-sqlite.db'));
$postgres = fetch('postgresql://eneba@127.0.0.1:5433/eneba_marketplace_compare?serverVersion=18');

$shellEqual = $sqlite['shell'] === $postgres['shell'];
$homepageEqual = $sqlite['homepage'] === $postgres['homepage'];

echo 'Shell payloads equal: '.($shellEqual ? 'yes' : 'no').PHP_EOL;
echo 'Homepage payloads equal: '.($homepageEqual ? 'yes' : 'no').PHP_EOL;

if (!$shellEqual || !$homepageEqual) {
    file_put_contents(dirname(__DIR__).'/var/compare-sqlite.json', json_encode($sqlite, JSON_PRETTY_PRINT));
    file_put_contents(dirname(__DIR__).'/var/compare-postgres.json', json_encode($postgres, JSON_PRETTY_PRINT));
    exit(1);
}

exit(0);