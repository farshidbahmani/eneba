<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Cms;

/**
 * Default JSON payloads for rows in the {@see \Marketplace\Persistence\Entity\Cms\Setting} table.
 */
final class SettingDefaults
{
    public const KEY_GENERAL = 'general';
    public const KEY_CLOUDFLARE_R2 = 'cloudflare_r2';

    /** @return array<string, mixed> */
    public static function general(): array
    {
        return [
            'site_name' => '',
            'site_description' => '',
            'logo' => null,
            'favicon' => null,
            'contact_email' => '',
            'contact_phone' => '',
        ];
    }

    /** @return array<string, mixed> */
    public static function cloudflareR2(): array
    {
        return [
            'account_id' => '',
            'access_key_id' => '',
            'secret_access_key' => '',
            'bucket_name' => '',
            'endpoint' => '',
            'public_url' => '',
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public static function allByKey(): array
    {
        return [
            self::KEY_GENERAL => self::general(),
            self::KEY_CLOUDFLARE_R2 => self::cloudflareR2(),
        ];
    }
}