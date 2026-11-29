<?php

declare(strict_types=1);

namespace App\Infrastructure\Health;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class ReadinessChecker
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Autowire('%env(REDIS_URL)%')]
        private string $redisUrl,
        #[Autowire('%env(MESSENGER_TRANSPORT_DSN)%')]
        private string $messengerTransportDsn,
    ) {
    }

    public function isReady(): bool
    {
        if (!$this->pingDatabase()) {
            return false;
        }

        if ($this->redisUrl !== '' && !$this->pingRedis()) {
            return false;
        }

        if (str_starts_with($this->messengerTransportDsn, 'amqp://') && !$this->pingAmqp()) {
            return false;
        }

        return true;
    }

    private function pingDatabase(): bool
    {
        try {
            $connection = $this->entityManager->getConnection();
            \assert($connection instanceof Connection);
            $connection->executeQuery('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function pingRedis(): bool
    {
        if (!\extension_loaded('redis')) {
            return false;
        }

        $parts = parse_url($this->redisUrl);
        if (!\is_array($parts)) {
            return false;
        }

        $host = $parts['host'] ?? '127.0.0.1';
        $port = $parts['port'] ?? 6379;

        try {
            $redis = new \Redis();
            if (!$redis->connect((string) $host, (int) $port, 2.0)) {
                return false;
            }
            $auth = $parts['pass'] ?? null;
            if (\is_string($auth) && $auth !== '') {
                $redis->auth($auth);
            }
            $pong = $redis->ping();

            return $pong === true || $pong === '+PONG';
        } catch (\Throwable) {
            return false;
        }
    }

    private function pingAmqp(): bool
    {
        if (!\extension_loaded('amqp')) {
            return false;
        }

        try {
            $connection = new \AMQPConnection([
                'host' => $this->amqpHostFromDsn(),
                'port' => $this->amqpPortFromDsn(),
                'vhost' => $this->amqpVhostFromDsn(),
                'login' => $this->amqpLoginFromDsn(),
                'password' => $this->amqpPasswordFromDsn(),
                'connect_timeout' => 3.0,
                'read_timeout' => 3.0,
                'write_timeout' => 3.0,
            ]);
            $connection->connect();
            $connection->disconnect();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function amqpHostFromDsn(): string
    {
        $parts = parse_url($this->messengerTransportDsn);
        if (!\is_array($parts)) {
            return 'rabbitmq';
        }

        return (string) ($parts['host'] ?? 'rabbitmq');
    }

    private function amqpPortFromDsn(): int
    {
        $parts = parse_url($this->messengerTransportDsn);
        if (!\is_array($parts)) {
            return 5672;
        }

        return (int) ($parts['port'] ?? 5672);
    }

    private function amqpVhostFromDsn(): string
    {
        $path = parse_url($this->messengerTransportDsn, PHP_URL_PATH);
        if (!\is_string($path) || $path === '' || $path === '/') {
            return '/';
        }

        return rawurldecode($path);
    }

    private function amqpLoginFromDsn(): string
    {
        $parts = parse_url($this->messengerTransportDsn);

        return \is_array($parts) ? (string) ($parts['user'] ?? 'guest') : 'guest';
    }

    private function amqpPasswordFromDsn(): string
    {
        $parts = parse_url($this->messengerTransportDsn);

        return \is_array($parts) ? (string) ($parts['pass'] ?? '') : '';
    }
}