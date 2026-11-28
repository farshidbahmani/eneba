<?php

declare(strict_types=1);

namespace App\Service\Media;

use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final class MediaUploader
{
    public function __construct(
        private readonly MediaStorageInterface $storage,
        private readonly int $maxUploadBytes,
    ) {
    }

    public function upload(UploadedFile $file): MediaAsset
    {
        if (!$file->isValid()) {
            throw new \InvalidArgumentException('Upload failed.');
        }

        if ($file->getSize() === false || $file->getSize() > $this->maxUploadBytes) {
            throw new \InvalidArgumentException(sprintf('File exceeds maximum size (%d bytes).', $this->maxUploadBytes));
        }

        $mime = (string) $file->getMimeType();
        if (!AllowedMediaMimeTypes::allows($mime)) {
            throw new \InvalidArgumentException('File type not allowed.');
        }

        $extension = $file->guessExtension() ?? 'bin';
        $storageKey = sprintf('%s/%s.%s', date('Y/m'), Uuid::v4()->toRfc4122(), $extension);

        $dimensions = @getimagesize($file->getPathname());

        $this->storage->store($file, $storageKey);

        $asset = new MediaAsset(
            Uuid::v4(),
            $storageKey,
            $file->getClientOriginalName(),
            $mime,
            (int) $file->getSize(),
        );

        $size = is_array($dimensions) ? $dimensions : false;
        if (is_array($size)) {
            $asset->setWidth($size[0] !== false ? (int) $size[0] : null);
            $asset->setHeight($size[1] !== false ? (int) $size[1] : null);
        }

        return $asset;
    }
}