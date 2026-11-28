<?php

declare(strict_types=1);

namespace App\Service\Cms;

/**
 * Encrypts configured secret sub-fields inside setting JSON before persistence (PostgreSQL JSONB at rest).
 */
final class SettingValueProtector
{
    private const CIPHER_PREFIX = 'enc1:';
    private const OPENSSL_CIPHER = 'aes-256-gcm';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;

    public function __construct(
        private readonly SettingSecretFieldMap $secretFieldMap,
        private readonly string $encryptionKeyMaterial,
    ) {
    }

    /** @param array<string, mixed> $value */
    public function encryptForStorage(string $settingKey, array $value): array
    {
        foreach ($this->secretFieldMap->secretFieldsFor($settingKey) as $field) {
            if (!\array_key_exists($field, $value)) {
                continue;
            }
            $plain = $value[$field];
            if (!\is_string($plain) || $plain === '' || $this->isEncrypted($plain)) {
                continue;
            }
            $value[$field] = $this->encryptString($plain);
        }

        return $value;
    }

    /** @param array<string, mixed> $value */
    public function decryptForAdmin(string $settingKey, array $value): array
    {
        foreach ($this->secretFieldMap->secretFieldsFor($settingKey) as $field) {
            if (!\array_key_exists($field, $value)) {
                continue;
            }
            $stored = $value[$field];
            if (!\is_string($stored) || $stored === '' || !$this->isEncrypted($stored)) {
                continue;
            }
            try {
                $value[$field] = $this->decryptString($stored);
            } catch (\InvalidArgumentException) {
                // Wrong SETTING_ENCRYPTION_KEY / APP_SECRET since save — leave ciphertext for merge/re-save.
            }
        }

        return $value;
    }

    /** @param array<string, mixed> $value */
    public function hasUndecryptableSecrets(string $settingKey, array $value): bool
    {
        foreach ($this->secretFieldMap->secretFieldsFor($settingKey) as $field) {
            $stored = $value[$field] ?? null;
            if (!\is_string($stored) || !$this->isEncrypted($stored)) {
                continue;
            }
            try {
                $this->decryptString($stored);
            } catch (\InvalidArgumentException) {
                return true;
            }
        }

        return false;
    }

    /**
     * Strip secrets for any future read-model that must not leak credentials (e.g. logs, accidental API exposure).
     *
     * @param array<string, mixed> $value
     *
     * @return array<string, mixed>
     */
    public function redactSecrets(string $settingKey, array $value): array
    {
        foreach ($this->secretFieldMap->secretFieldsFor($settingKey) as $field) {
            if (\array_key_exists($field, $value)) {
                $value[$field] = null;
            }
        }

        return $value;
    }

    public function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::CIPHER_PREFIX);
    }

    private function encryptString(string $plaintext): string
    {
        $key = $this->deriveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $cipher = openssl_encrypt($plaintext, self::OPENSSL_CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Failed to encrypt setting value.');
        }

        return self::CIPHER_PREFIX.base64_encode($iv.$tag.$cipher);
    }

    private function decryptString(string $wrapped): string
    {
        if (!$this->isEncrypted($wrapped)) {
            return $wrapped;
        }

        $payload = base64_decode(substr($wrapped, \strlen(self::CIPHER_PREFIX)), true);
        if ($payload === false || \strlen($payload) < self::IV_LENGTH + self::TAG_LENGTH + 1) {
            throw new \InvalidArgumentException('Invalid encrypted setting value.');
        }

        $iv = substr($payload, 0, self::IV_LENGTH);
        $tag = substr($payload, self::IV_LENGTH, self::TAG_LENGTH);
        $cipher = substr($payload, self::IV_LENGTH + self::TAG_LENGTH);
        $key = $this->deriveKey();
        $plain = openssl_decrypt($cipher, self::OPENSSL_CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new \InvalidArgumentException('Failed to decrypt setting value.');
        }

        return $plain;
    }

    private function deriveKey(): string
    {
        if ($this->encryptionKeyMaterial === '') {
            throw new \RuntimeException('SETTING_ENCRYPTION_KEY (or APP_SECRET) must be configured for encrypted settings.');
        }

        return hash('sha256', $this->encryptionKeyMaterial, true);
    }
}