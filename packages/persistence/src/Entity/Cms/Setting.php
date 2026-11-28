<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Cms;

use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Cms\SettingDefaults;
use Symfony\Component\Uid\Uuid;

/**
 * Key/value CMS configuration (JSONB per section). One row per section ({@see SettingDefaults}).
 *
 * Sensitive sections (e.g. cloudflare_r2) must not be exposed via public Discovery APIs.
 */
#[ORM\Entity]
#[ORM\Table(name: 'setting')]
#[ORM\UniqueConstraint(name: 'uniq_setting_key', columns: ['key'])]
class Setting
{
    public const ID_GENERAL = '00000000-0000-4000-8000-000000000010';
    public const ID_CLOUDFLARE_R2 = '00000000-0000-4000-8000-000000000011';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(name: 'key', length: 128)]
    private string $key;

    /** @var array<string, mixed> */
    #[ORM\Column(type: 'json')]
    private array $value;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    /**
     * @param array<string, mixed> $value
     */
    public function __construct(Uuid $id, string $key, array $value)
    {
        $this->id = $id;
        $this->key = $key;
        $this->value = $value;
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public static function idForKey(string $key): Uuid
    {
        return match ($key) {
            SettingDefaults::KEY_GENERAL => Uuid::fromString(self::ID_GENERAL),
            SettingDefaults::KEY_CLOUDFLARE_R2 => Uuid::fromString(self::ID_CLOUDFLARE_R2),
            default => Uuid::v7(),
        };
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    /** @return array<string, mixed> */
    public function getValue(): array
    {
        return $this->value;
    }

    /** @param array<string, mixed> $value */
    public function setValue(array $value): void
    {
        $this->value = $value;
        $this->touch();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}