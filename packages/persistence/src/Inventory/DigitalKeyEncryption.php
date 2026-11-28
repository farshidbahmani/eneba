<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Inventory;

/** ADR-0036 application-level AES-256-GCM for digital keys. */
final class DigitalKeyEncryption
{
    private const KEY_VERSION = 1;

    public function __construct(
        private readonly string $encryptionSecret,
    ) {
    }

    /**
     * @return array{ciphertext: string, nonce: string, keyVersion: int}
     */
    public function encrypt(string $plaintext): array
    {
        $key = $this->deriveKey();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($ciphertext === false) {
            throw new \RuntimeException('Key encryption failed.');
        }

        return [
            'ciphertext' => base64_encode($ciphertext.'|'.$tag),
            'nonce' => base64_encode($iv),
            'keyVersion' => self::KEY_VERSION,
        ];
    }

    public function decrypt(string $ciphertextB64, string $nonceB64, int $keyVersion): string
    {
        if ($keyVersion !== self::KEY_VERSION) {
            throw new \RuntimeException('Unsupported key encryption version.');
        }

        $key = $this->deriveKey();
        $packed = base64_decode($ciphertextB64, true);
        $iv = base64_decode($nonceB64, true);
        if ($packed === false || $iv === false || !str_contains($packed, '|')) {
            throw new \RuntimeException('Invalid encrypted key payload.');
        }

        [$ciphertext, $tag] = explode('|', $packed, 2);
        $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new \RuntimeException('Key decryption failed.');
        }

        return $plaintext;
    }

    private function deriveKey(): string
    {
        return hash_hmac('sha256', 'marketplace-digital-key-v1', $this->encryptionSecret, true);
    }
}