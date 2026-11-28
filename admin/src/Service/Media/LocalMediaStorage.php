<?php

declare(strict_types=1);

namespace App\Service\Media;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class LocalMediaStorage implements MediaStorageInterface
{
    public function __construct(
        private readonly string $storageDir,
        private readonly Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function store(UploadedFile $file, string $storageKey): string
    {
        $this->assertSafeKey($storageKey);
        $target = $this->absolutePath($storageKey);
        $this->filesystem->mkdir(\dirname($target));

        $file->move(\dirname($target), basename($target));

        return $storageKey;
    }

    public function delete(string $storageKey): void
    {
        $this->assertSafeKey($storageKey);
        $path = $this->absolutePath($storageKey);
        if ($this->filesystem->exists($path)) {
            $this->filesystem->remove($path);
        }
    }

    public function absolutePath(string $storageKey): string
    {
        $this->assertSafeKey($storageKey);

        return $this->storageDir.\DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $storageKey);
    }

    private function assertSafeKey(string $storageKey): void
    {
        if ($storageKey === '' || str_contains($storageKey, '..') || str_starts_with($storageKey, '/')) {
            throw new \InvalidArgumentException('Invalid media storage key.');
        }
    }
}