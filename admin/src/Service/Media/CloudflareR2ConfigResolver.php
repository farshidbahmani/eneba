<?php

declare(strict_types=1);

namespace App\Service\Media;

use App\Service\Cms\SettingValueProtector;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Cms\CloudflareR2PublicUrlReader;
use Marketplace\Persistence\Cms\SettingDefaults;
use Marketplace\Persistence\Entity\Cms\Setting;

/**
 * Loads decrypted Cloudflare R2 credentials from the {@see Setting} table for internal storage use.
 */
final class CloudflareR2ConfigResolver
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SettingValueProtector $valueProtector,
    ) {
    }

  /**
   * @return array{
   *   bucket: string,
   *   endpoint: string,
   *   access_key_id: string,
   *   secret_access_key: string,
   *   public_url: string
   * }|null
   */
    public function resolve(): ?array
    {
        $setting = $this->entityManager->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_CLOUDFLARE_R2]);
        if (!$setting instanceof Setting) {
            return null;
        }

        $key = SettingDefaults::KEY_CLOUDFLARE_R2;
        /** @var array<string, mixed> $value */
        $value = $this->valueProtector->decryptForAdmin($key, $setting->getValue());

        $bucket = trim((string) ($value['bucket_name'] ?? ''));
        $accessKeyId = trim((string) ($value['access_key_id'] ?? ''));
        $secret = trim((string) ($value['secret_access_key'] ?? ''));

        $endpoint = trim((string) ($value['endpoint'] ?? ''));
        if ($endpoint === '') {
            $accountId = trim((string) ($value['account_id'] ?? ''));
            if ($accountId !== '') {
                $endpoint = sprintf('https://%s.r2.cloudflarestorage.com', $accountId);
            }
        }

        if ($bucket === '' || $endpoint === '' || $accessKeyId === '' || $secret === '') {
            return null;
        }

        return [
            'bucket' => $bucket,
            'endpoint' => $endpoint,
            'access_key_id' => $accessKeyId,
            'secret_access_key' => $secret,
            'public_url' => trim((string) ($value['public_url'] ?? '')),
        ];
    }

    public function publicBaseUrl(): ?string
    {
        $setting = $this->entityManager->getRepository(Setting::class)->findOneBy(['key' => SettingDefaults::KEY_CLOUDFLARE_R2]);
        if (!$setting instanceof Setting) {
            return null;
        }

        return CloudflareR2PublicUrlReader::publicBaseUrl($setting->getValue());
    }
}