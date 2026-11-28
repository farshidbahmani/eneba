<?php

declare(strict_types=1);

namespace App\Service\Media;

use Aws\S3\S3Client;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class CloudflareR2MediaStorage implements MediaStorageInterface
{
    public function __construct(
        private readonly CloudflareR2ConfigResolver $configResolver,
    ) {
    }

    public function store(UploadedFile $file, string $storageKey): string
    {
        $this->assertSafeKey($storageKey);

        $config = $this->requireConfig();
        $mime = (string) $file->getMimeType();

        $this->client($config)->putObject([
            'Bucket' => $config['bucket'],
            'Key' => $storageKey,
            'Body' => fopen($file->getPathname(), 'rb'),
            'ContentType' => $mime !== '' ? $mime : 'application/octet-stream',
        ]);

        return $storageKey;
    }

    public function delete(string $storageKey): void
    {
        $this->assertSafeKey($storageKey);

        $config = $this->requireConfig();

        $this->client($config)->deleteObject([
            'Bucket' => $config['bucket'],
            'Key' => $storageKey,
        ]);
    }

    public function absolutePath(string $storageKey): string
    {
        throw new \RuntimeException('Cloudflare R2 storage has no local path for '.$storageKey.'.');
    }

    /** @param array{bucket: string, endpoint: string, access_key_id: string, secret_access_key: string, public_url: string} $config */
    private function client(array $config): S3Client
    {
        return new S3Client([
            'version' => 'latest',
            'region' => 'auto',
            'endpoint' => $config['endpoint'],
            'credentials' => [
                'key' => $config['access_key_id'],
                'secret' => $config['secret_access_key'],
            ],
            'use_path_style_endpoint' => false,
        ]);
    }

    /** @return array{bucket: string, endpoint: string, access_key_id: string, secret_access_key: string, public_url: string} */
    private function requireConfig(): array
    {
        $config = $this->configResolver->resolve();
        if ($config === null) {
            throw new \InvalidArgumentException(
                'Cloudflare R2 is not configured. Save bucket, endpoint, and API credentials under System → Cloudflare R2.'
            );
        }

        return $config;
    }

    private function assertSafeKey(string $storageKey): void
    {
        if ($storageKey === '' || str_contains($storageKey, '..') || str_starts_with($storageKey, '/')) {
            throw new \InvalidArgumentException('Invalid media storage key.');
        }
    }
}