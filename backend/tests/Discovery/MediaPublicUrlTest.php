<?php

declare(strict_types=1);

namespace App\Tests\Discovery;

use App\Discovery\Application\PublicCdnBaseUrlResolverInterface;
use App\Discovery\Application\StoredMediaUrlResolver;
use Marketplace\Persistence\Cms\PublicMediaUrl;
use PHPUnit\Framework\TestCase;

final class MediaPublicUrlTest extends TestCase
{
    public function testStorageKeyUsesCdnWithoutMediaPrefix(): void
    {
        $url = PublicMediaUrl::forStorageKey(
            'cms/2026/logo.png',
            'https://cdn.example.test',
            'http://127.0.0.1:8000',
        );

        self::assertSame('https://cdn.example.test/cms/2026/logo.png', $url);
    }

    public function testStorageKeyFallsBackToLocalMediaRoute(): void
    {
        $url = PublicMediaUrl::forStorageKey(
            'cms/2026/logo.png',
            null,
            'http://127.0.0.1:8000',
        );

        self::assertSame('http://127.0.0.1:8000/media/cms/2026/logo.png', $url);
    }

    public function testRewritesSeedMediaHostToCdn(): void
    {
        $cdn = new class implements PublicCdnBaseUrlResolverInterface {
            public function resolve(): ?string
            {
                return 'https://pub-abc.r2.dev';
            }
        };

        $resolver = new StoredMediaUrlResolver($cdn, 'http://127.0.0.1:8000');

        self::assertSame(
            'https://pub-abc.r2.dev/covers/foo-thumb.webp',
            $resolver->resolve('https://media.example.test/covers/foo-thumb.webp'),
        );
    }

    public function testRewritesLegacyBackendMediaUrlToCdn(): void
    {
        $cdn = new class implements PublicCdnBaseUrlResolverInterface {
            public function resolve(): ?string
            {
                return 'https://pub-abc.r2.dev';
            }
        };

        $resolver = new StoredMediaUrlResolver($cdn, 'http://127.0.0.1:8000');

        self::assertSame(
            'https://pub-abc.r2.dev/cms/2026/logo.png',
            $resolver->resolve('http://127.0.0.1:8000/media/cms/2026/logo.png'),
        );
    }
}