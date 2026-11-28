<?php

declare(strict_types=1);

namespace App\Service\Media;

use Symfony\Component\HttpFoundation\File\UploadedFile;

interface MediaStorageInterface
{
    public function store(UploadedFile $file, string $storageKey): string;

    public function delete(string $storageKey): void;

    public function absolutePath(string $storageKey): string;
}