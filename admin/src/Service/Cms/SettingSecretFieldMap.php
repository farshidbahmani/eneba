<?php

declare(strict_types=1);

namespace App\Service\Cms;

use Marketplace\Persistence\Cms\SettingDefaults;

/**
 * Fields stored encrypted inside JSONB values (admin writes only; never returned on public APIs).
 */
final class SettingSecretFieldMap
{
  /** @var array<string, list<string>> */
  private const SECRET_FIELDS_BY_KEY = [
    SettingDefaults::KEY_CLOUDFLARE_R2 => ['access_key_id', 'secret_access_key'],
  ];

  /** @return list<string> */
  public function secretFieldsFor(string $settingKey): array
  {
    return self::SECRET_FIELDS_BY_KEY[$settingKey] ?? [];
  }
}