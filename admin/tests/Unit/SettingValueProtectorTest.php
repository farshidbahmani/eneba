<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\Cms\SettingSecretFieldMap;
use App\Service\Cms\SettingValueProtector;
use Marketplace\Persistence\Cms\SettingDefaults;
use PHPUnit\Framework\TestCase;

final class SettingValueProtectorTest extends TestCase
{
  private SettingValueProtector $protector;

  protected function setUp(): void
  {
    $this->protector = new SettingValueProtector(new SettingSecretFieldMap(), 'test-encryption-key-material');
  }

  public function testEncryptsCloudflareSecretsButLeavesEmptyStringsPlain(): void
  {
    $value = SettingDefaults::cloudflareR2();
    $value['access_key_id'] = 'AKIA_TEST';
    $value['secret_access_key'] = 's3cr3t';

    $stored = $this->protector->encryptForStorage(SettingDefaults::KEY_CLOUDFLARE_R2, $value);

    self::assertTrue($this->protector->isEncrypted($stored['access_key_id']));
    self::assertTrue($this->protector->isEncrypted($stored['secret_access_key']));
    self::assertSame('', $stored['account_id']);

    $roundTrip = $this->protector->decryptForAdmin(SettingDefaults::KEY_CLOUDFLARE_R2, $stored);
    self::assertSame('AKIA_TEST', $roundTrip['access_key_id']);
    self::assertSame('s3cr3t', $roundTrip['secret_access_key']);
  }

  public function testDecryptForAdminSurvivesWrongKeyWithoutThrowing(): void
  {
    $other = new SettingValueProtector(new SettingSecretFieldMap(), 'other-key-material');
    $value = SettingDefaults::cloudflareR2();
    $value['secret_access_key'] = 'very-secret';

    $stored = $other->encryptForStorage(SettingDefaults::KEY_CLOUDFLARE_R2, $value);
    $result = $this->protector->decryptForAdmin(SettingDefaults::KEY_CLOUDFLARE_R2, $stored);

    self::assertTrue($this->protector->isEncrypted($result['secret_access_key']));
    self::assertTrue($this->protector->hasUndecryptableSecrets(SettingDefaults::KEY_CLOUDFLARE_R2, $stored));
  }

  public function testRedactSecretsRemovesCredentialFields(): void
  {
    $value = SettingDefaults::cloudflareR2();
    $value['secret_access_key'] = 'enc1:fake';

    $redacted = $this->protector->redactSecrets(SettingDefaults::KEY_CLOUDFLARE_R2, $value);
    self::assertNull($redacted['secret_access_key']);
    self::assertNull($redacted['access_key_id']);
  }
}