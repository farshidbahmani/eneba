<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Cms;

/**
 * Reads the non-secret {@code public_url} from a {@see SettingDefaults::KEY_CLOUDFLARE_R2} JSON value.
 */
final class CloudflareR2PublicUrlReader
{
    /**
     * @param array<string, mixed> $value
     */
    public static function publicBaseUrl(array $value): ?string
    {
        $url = trim((string) ($value['public_url'] ?? ''));

        return $url !== '' ? $url : null;
    }
}