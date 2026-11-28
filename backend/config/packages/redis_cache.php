<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $redisUrl = $_ENV['REDIS_URL'] ?? $_SERVER['REDIS_URL'] ?? '';
    if ($redisUrl === '') {
        return;
    }

    $container->extension('framework', [
        'cache' => [
            'app' => 'cache.adapter.redis',
            'default_redis_provider' => $redisUrl,
            'pools' => [
                'cache.storefront_shell' => [
                    'adapter' => 'cache.adapter.redis_tag_aware',
                ],
            ],
        ],
    ]);
};